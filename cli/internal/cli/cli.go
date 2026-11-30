package cli

import (
	"bytes"
	"encoding/json"
	"errors"
	"flag"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"os"
	"os/exec"
	"os/signal"
	"path/filepath"
	"strings"
	"syscall"
	"time"

	"strongbox/cli/internal/prompt"
)

const timeout = 15 * time.Second

type config struct{ URL string `json:"url"` }
type resource struct{ ID, Name, Slug string }
type secret struct{ ID, Key string }
type response[T any] struct{ Data T `json:"data"` }
type client struct{ baseURL, token string; http *http.Client }

func Run(args []string, in io.Reader, out, errOut io.Writer) int {
	if len(args) == 0 { usage(errOut); return 2 }
	switch args[0] {
	case "login": return login(args[1:], in, out, errOut)
	case "logout": fmt.Fprintln(out, "Credentials are environment-only; run: unset STRONGBOX_TOKEN"); return 0
	case "projects", "environments", "get", "set", "export", "run": return command(args, in, out, errOut)
	default: usage(errOut); return 2
	}
}

func login(args []string, in io.Reader, out, errOut io.Writer) int {
	fs := flag.NewFlagSet("login", flag.ContinueOnError); fs.SetOutput(errOut)
	server := fs.String("url", "", "Strongbox URL")
	if fs.Parse(args) != nil { return 2 }
	if *server == "" { fmt.Fprint(errOut, "Strongbox URL: "); if _, err := fmt.Fscan(in, server); err != nil { return 1 } }
	if !validURL(*server) { fmt.Fprintln(errOut, "login: URL must be http or https"); return 2 }
	if _, err := prompt.Secret("Access token (not stored): ", in, errOut); err != nil { fmt.Fprintln(errOut, "login: could not read token"); return 1 }
	if err := saveConfig(configPath(), config{URL: strings.TrimRight(*server, "/")}); err != nil { fmt.Fprintln(errOut, "login:", err); return 1 }
	fmt.Fprintln(out, "Saved URL. Tokens are never stored; set STRONGBOX_TOKEN for each shell.")
	return 0
}

func command(args []string, in io.Reader, out, errOut io.Writer) int {
	name := args[0]; fs := flag.NewFlagSet(name, flag.ContinueOnError); fs.SetOutput(errOut)
	organisation := fs.String("organisation", "", "organisation ID")
	project := fs.String("project", "", "project ID")
	environment := fs.String("environment", "", "environment ID")
	format := fs.String("format", "dotenv", "export format: dotenv or json")
	value := fs.String("value", "", "secret value")
	if fs.Parse(args[1:]) != nil { return 2 }
	c, err := newClient(); if err != nil { return report(errOut, name, err) }
	positionals := fs.Args()
	switch name {
	case "projects":
		if *organisation == "" { return required(errOut, name, "--organisation") }
		items, err := c.projects(*organisation); if err != nil { return report(errOut, name, err) }; return printResources(out, items)
	case "environments":
		if *project == "" { return required(errOut, name, "--project") }
		items, err := c.environments(*project); if err != nil { return report(errOut, name, err) }; return printResources(out, items)
	case "get":
		if *environment == "" { return required(errOut, name, "--environment") }; if len(positionals) != 1 { return positional(errOut, name, "KEY") }
		secret, err := c.get(*environment, positionals[0]); if err != nil { return report(errOut, name, err) }; fmt.Fprintln(out, secret.Value); return 0
	case "set":
		if *environment == "" { return required(errOut, name, "--environment") }; if len(positionals) != 1 { return positional(errOut, name, "KEY") }
		if *value == "" { *value, err = prompt.Secret("Secret value: ", in, errOut); if err != nil { return report(errOut, name, err) } }
		return report(errOut, name, c.set(*environment, positionals[0], *value))
	case "export":
		if *environment == "" { return required(errOut, name, "--environment") }; if len(positionals) != 0 || (*format != "dotenv" && *format != "json") { fmt.Fprintln(errOut, "export: --format must be dotenv or json"); return 2 }
		contents, err := c.export(*environment, *format); if err != nil { return report(errOut, name, err) }; _, _ = out.Write(contents); return 0
	case "run":
		if *environment == "" { return required(errOut, name, "--environment") }; return run(c, *environment, positionals, in, out, errOut)
	}
	return 2
}

func printResources(out io.Writer, items []resource) int { for _, item := range items { fmt.Fprintf(out, "%s\t%s\n", item.ID, item.Name) }; return 0 }
func required(errOut io.Writer, command, value string) int { fmt.Fprintf(errOut, "%s: %s is required\n", command, value); return 2 }
func positional(errOut io.Writer, command, value string) int { fmt.Fprintf(errOut, "%s: %s is required\n", command, value); return 2 }

func run(c *client, environment string, command []string, in io.Reader, out, errOut io.Writer) int {
	if len(command) == 0 { return positional(errOut, "run", "command after --") }
	contents, err := c.export(environment, "json"); if err != nil { return report(errOut, "run", err) }
	var values map[string]string
	if err := json.Unmarshal(contents, &values); err != nil { return report(errOut, "run", err) }
	child := exec.Command(command[0], command[1:]...)
	child.Env, child.Stdin, child.Stdout, child.Stderr = mergeEnvironment(os.Environ(), values), in, out, errOut
	if err := child.Start(); err != nil { return report(errOut, "run", err) }
	signals := make(chan os.Signal, 1); signal.Notify(signals, os.Interrupt, syscall.SIGTERM, syscall.SIGHUP)
	done := make(chan struct{})
	go func() { for { select { case signal := <-signals: _ = child.Process.Signal(signal); case <-done: return } } }()
	err = child.Wait(); close(done); signal.Stop(signals)
	if err != nil { var exit *exec.ExitError; if errors.As(err, &exit) { return exit.ExitCode() }; return report(errOut, "run", err) }
	return 0
}

func mergeEnvironment(parent []string, values map[string]string) []string {
	merged := make(map[string]string, len(parent)+len(values))
	for _, entry := range parent { if key, value, ok := strings.Cut(entry, "="); ok { merged[key] = value } }
	for key, value := range values { merged[key] = value }
	env := make([]string, 0, len(merged)); for key, value := range merged { env = append(env, key+"="+value) }
	return env
}

func newClient() (*client, error) { cfg, _ := loadConfig(configPath()); base := os.Getenv("STRONGBOX_URL"); if base == "" { base = cfg.URL }; token := os.Getenv("STRONGBOX_TOKEN"); if !validURL(base) { return nil, errors.New("set STRONGBOX_URL or run login") }; if token == "" { return nil, errors.New("set STRONGBOX_TOKEN") }; return &client{strings.TrimRight(base, "/"), token, &http.Client{Timeout: timeout}}, nil }
func (c *client) endpoint(path string) string { return c.baseURL + "/api/v1/" + path }
func (c *client) projects(organisation string) ([]resource, error) { var data response[[]resource]; err := c.request(http.MethodGet, c.endpoint("organisations/"+url.PathEscape(organisation)+"/projects"), nil, &data); return data.Data, err }
func (c *client) environments(project string) ([]resource, error) { var data response[[]resource]; err := c.request(http.MethodGet, c.endpoint("projects/"+url.PathEscape(project)+"/environments"), nil, &data); return data.Data, err }
func (c *client) get(environment, key string) (struct{ Key, Value string }, error) { var data response[struct{ Key, Value string }]; err := c.request(http.MethodGet, c.endpoint("environments/"+url.PathEscape(environment)+"/secrets/"+url.PathEscape(key)), nil, &data); return data.Data, err }
func (c *client) set(environment, key, value string) error { return c.request(http.MethodPut, c.endpoint("environments/"+url.PathEscape(environment)+"/secrets/"+url.PathEscape(key)), map[string]string{"value": value}, nil) }
func (c *client) export(environment, format string) ([]byte, error) { target := c.endpoint("environments/"+url.PathEscape(environment)+"/export?format="+url.QueryEscape(format)); var contents []byte; err := c.request(http.MethodGet, target, nil, &contents); return contents, err }
func (c *client) request(method, target string, payload any, destination any) error { var body io.Reader; if payload != nil { encoded, err := json.Marshal(payload); if err != nil { return err }; body = bytes.NewReader(encoded) }; request, err := http.NewRequest(method, target, body); if err != nil { return err }; request.Header.Set("Accept", "application/json"); request.Header.Set("Authorization", "Bearer "+c.token); if payload != nil { request.Header.Set("Content-Type", "application/json") }; response, err := c.http.Do(request); if err != nil { return err }; defer response.Body.Close(); if response.StatusCode < 200 || response.StatusCode > 299 { return fmt.Errorf("server returned %s", response.Status) }; if destination == nil { return nil }; if raw, ok := destination.(*[]byte); ok { *raw, err = io.ReadAll(response.Body); return err }; return json.NewDecoder(response.Body).Decode(destination) }
func report(errOut io.Writer, command string, err error) int { if err != nil { fmt.Fprintln(errOut, command+":", redact(err.Error())); return 1 }; return 0 }
func validURL(raw string) bool { parsed, err := url.Parse(raw); return err == nil && (parsed.Scheme == "http" || parsed.Scheme == "https") && parsed.Host != "" }
func redact(value string) string { for _, name := range []string{"STRONGBOX_TOKEN", "Authorization", "Bearer"} { value = strings.ReplaceAll(value, name, "[REDACTED]") }; return value }
func configPath() string { home, err := os.UserHomeDir(); if err != nil { return ".strongbox.json" }; return filepath.Join(home, ".config", "strongbox", "config.json") }
func loadConfig(path string) (config, error) { file, err := os.Open(path); if err != nil { return config{}, err }; defer file.Close(); var cfg config; return cfg, json.NewDecoder(file).Decode(&cfg) }
func saveConfig(path string, cfg config) error { if err := os.MkdirAll(filepath.Dir(path), 0700); err != nil { return err }; encoded, err := json.Marshal(cfg); if err != nil { return err }; return os.WriteFile(path, append(encoded, '\n'), 0600) }
func usage(errOut io.Writer) { fmt.Fprintln(errOut, "usage: strongbox <login|logout|projects|environments|get|set|export|run> [flags]") }
