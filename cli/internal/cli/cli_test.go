package cli

import (
	"net/http"
	"net/http/httptest"
	"reflect"
	"strings"
	"testing"
)

func TestValidURL(t *testing.T) { for _, raw := range []string{"https://strongbox.test", "http://localhost:8000"} { if !validURL(raw) { t.Fatalf("expected %q to be valid", raw) } }; for _, raw := range []string{"", "ftp://strongbox.test", "https:///missing-host"} { if validURL(raw) { t.Fatalf("expected %q to be invalid", raw) } } }

func TestAPIEndpoints(t *testing.T) {
	server := httptest.NewServer(http.HandlerFunc(func(writer http.ResponseWriter, request *http.Request) {
		if got, want := request.Header.Get("Authorization"), "Bearer test-token"; got != want { t.Fatalf("Authorization = %q", got) }
		switch request.URL.Path {
		case "/api/v1/organisations/org/projects": _, _ = writer.Write([]byte(`{"data":[{"id":"project-1","name":"Project"}]}`))
		case "/api/v1/projects/project-1/environments": _, _ = writer.Write([]byte(`{"data":[{"id":"dev","name":"Development"}]}`))
		case "/api/v1/environments/dev/secrets/APP_KEY": if request.Method == http.MethodGet { _, _ = writer.Write([]byte(`{"data":{"key":"APP_KEY","value":"secret"}}`)); return }; if request.Method != http.MethodPut { t.Fatalf("method = %s", request.Method) }
		case "/api/v1/environments/dev/export": if got := request.URL.Query().Get("format"); got != "json" { t.Fatalf("format = %q", got) }; _, _ = writer.Write([]byte(`{"APP_KEY":"secret"}`))
		default: t.Fatalf("path = %q", request.URL.Path)
		}
	}))
	defer server.Close()
	c := &client{baseURL: server.URL, token: "test-token", http: server.Client()}
	if projects, err := c.projects("org"); err != nil || len(projects) != 1 || projects[0].ID != "project-1" { t.Fatalf("projects() = %#v, %v", projects, err) }
	if environments, err := c.environments("project-1"); err != nil || len(environments) != 1 || environments[0].ID != "dev" { t.Fatalf("environments() = %#v, %v", environments, err) }
	if secret, err := c.get("dev", "APP_KEY"); err != nil || secret.Value != "secret" { t.Fatalf("get() = %#v, %v", secret, err) }
	if err := c.set("dev", "APP_KEY", "updated"); err != nil { t.Fatal(err) }
	if contents, err := c.export("dev", "json"); err != nil || string(contents) != `{"APP_KEY":"secret"}` { t.Fatalf("export() = %q, %v", contents, err) }
}

func TestMergeEnvironmentOverridesWithoutDuplicates(t *testing.T) {
	got := mergeEnvironment([]string{"PATH=/bin", "APP_KEY=old", "APP_KEY=older"}, map[string]string{"APP_KEY": "new", "DB_HOST": "localhost"})
	if len(got) != 3 { t.Fatalf("mergeEnvironment() returned %d entries, want 3", len(got)) }
	values := map[string]string{}
	for _, entry := range got { key, value, _ := strings.Cut(entry, "="); values[key] = value }
	if want := map[string]string{"PATH": "/bin", "APP_KEY": "new", "DB_HOST": "localhost"}; !reflect.DeepEqual(values, want) { t.Fatalf("mergeEnvironment() = %#v, want %#v", values, want) }
}
