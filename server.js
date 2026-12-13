import { spawn } from 'child_process';
import path from 'path';
import { fileURLToPath } from 'url';
import fs from 'fs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

console.log('--- Starting Custom PHP Wrapper Server via Node.js ---');
console.log('Current working directory:', process.cwd());

// Resolve the port to listen on:
// 1. Check command line arguments for --port or -p (e.g. from npm run dev --port 3000)
// 2. Check process.env.PORT (but ignore '8080' as it is reserved for the Nginx reverse proxy)
// 3. Check process.env.DEFAULT_APP_PORT
// 4. Default to '3000'
let port = '';

const args = process.argv;
for (let i = 0; i < args.length; i++) {
  if (args[i] === '--port' || args[i] === '-p') {
    if (args[i + 1]) {
      port = args[i + 1];
    }
  } else if (args[i].startsWith('--port=')) {
    port = args[i].split('=')[1];
  }
}

if (!port) {
  if (process.env.PORT && process.env.PORT !== '8080') {
    port = process.env.PORT;
  } else if (process.env.DEFAULT_APP_PORT) {
    port = process.env.DEFAULT_APP_PORT;
  } else {
    port = '3000';
  }
}

console.log(`Resolved port to use: ${port}`);

const frankenphpPath = path.join(__dirname, 'bin', 'frankenphp');
let phpProcess;

if (fs.existsSync(frankenphpPath)) {
  console.log(`Launching FrankenPHP server on 0.0.0.0:${port}...`);
  phpProcess = spawn(frankenphpPath, ['php-server', '--listen', `:${port}`, '--root', '.'], {
    stdio: 'inherit',
    shell: false
  });
} else {
  const localPhpExe = path.join(__dirname, 'bin', 'php.exe');
  const localPhpIni = path.join(__dirname, 'bin', 'php.ini');
  let phpExecutable = 'php';
  if (fs.existsSync(localPhpExe)) {
    phpExecutable = localPhpExe;
  } else if (fs.existsSync('/usr/bin/php')) {
    phpExecutable = '/usr/bin/php';
  } else if (fs.existsSync('/usr/local/bin/php')) {
    phpExecutable = '/usr/local/bin/php';
  }
  const phpArgs = fs.existsSync(localPhpIni) && phpExecutable === localPhpExe
    ? ['-c', localPhpIni, '-S', `0.0.0.0:${port}`]
    : ['-S', `0.0.0.0:${port}`];
  console.log(`Launching PHP built-in server using ${phpExecutable} on 0.0.0.0:${port}...`);
  phpProcess = spawn(phpExecutable, phpArgs, {
    stdio: 'inherit',
    shell: false
  });
}

phpProcess.on('error', (err) => {
  console.error('Failed to start PHP child process:', err);
});

phpProcess.on('exit', (code, signal) => {
  console.log(`PHP process exited with code ${code} and signal ${signal}`);
  process.exit(code || 0);
});

// Handle graceful shutdown
process.on('SIGINT', () => {
  phpProcess.kill('SIGINT');
  process.exit();
});

process.on('SIGTERM', () => {
  phpProcess.kill('SIGTERM');
  process.exit();
});
