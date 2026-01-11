class Logger {
  constructor() {
    this.isDev = window.location.hostname === 'localhost';
    this.logs = [];
  }

  log(level, message) {
    const timestamp = new Date().toISOString();
    const formattedMessage = typeof message === 'object' ? JSON.stringify(message, null, 2) : message;
    const logEntry = `${timestamp} [${level.toUpperCase()}] ${formattedMessage}`;
    this.logs.push(logEntry);

    if (this.isDev || level !== 'debug') {
      let color;
      switch (level) {
        case 'debug': color = 'color: blue;'; break;
        case 'info': color = 'color: green;'; break;
        case 'warn': color = 'color: orange;'; break;
        case 'error': color = 'color: red;'; break;
        default: color = 'color: black;';
      }
      console.log(`%c${logEntry}`, color);
    }
  }

  debug(message) {
    this.log('debug', message);
  }

  info(message) {
    this.log('info', message);
  }

  warn(message) {
    this.log('warn', message);
  }

  error(message) {
    this.log('error', message);
  }

  exportLogs() {
    return this.logs;
  }

  clearLogs() {
    this.logs = [];
  }
}

window.logger = new Logger();