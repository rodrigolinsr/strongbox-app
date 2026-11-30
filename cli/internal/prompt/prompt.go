package prompt

import (
	"bufio"
	"fmt"
	"io"
	"os"
	"strings"
	"syscall"
	"unsafe"
)

// Secret reads from the controlling terminal without echo where the platform supports it.
func Secret(label string, fallback io.Reader, errOut io.Writer) (string, error) {
	terminal, err := os.OpenFile("/dev/tty", os.O_RDWR, 0)
	if err != nil {
		fmt.Fprint(errOut, label)
		return readLine(fallback)
	}
	defer terminal.Close()

	fmt.Fprint(terminal, label)
	state := &syscall.Termios{}
	if _, _, errno := syscall.Syscall6(syscall.SYS_IOCTL, terminal.Fd(), syscall.TCGETS, uintptr(unsafePointer(state)), 0, 0, 0); errno != 0 {
		return readLine(terminal)
	}
	original := *state
	state.Lflag &^= syscall.ECHO
	if _, _, errno := syscall.Syscall6(syscall.SYS_IOCTL, terminal.Fd(), syscall.TCSETS, uintptr(unsafePointer(state)), 0, 0, 0); errno != 0 {
		return readLine(terminal)
	}
	defer func() {
		_, _, _ = syscall.Syscall6(syscall.SYS_IOCTL, terminal.Fd(), syscall.TCSETS, uintptr(unsafePointer(&original)), 0, 0, 0)
		fmt.Fprintln(terminal)
	}()
	return readLine(terminal)
}

func readLine(reader io.Reader) (string, error) {
	value, err := bufio.NewReader(reader).ReadString('\n')
	if err == io.EOF && value != "" {
		err = nil
	}
	return strings.TrimSpace(value), err
}

// unsafePointer is isolated to keep terminal-specific code out of the CLI package.
func unsafePointer(value *syscall.Termios) unsafe.Pointer { return unsafe.Pointer(value) }
