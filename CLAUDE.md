# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

PayrollPro is an HR system (time clock, vacations, payslips) in plain PHP with a hand-written MVC, on XAMPP. UI text, identifiers, comments and commit messages are in Portuguese. No Composer, build step or third-party libraries. Local PHP is 7.4, so no 8.x syntax. Setup, deploy and demo logins are in `README.md`.

## Commands

```powershell
C:\xampp\php\php.exe -l app\Core\App.php          # lint one file
C:\xampp\php\php.exe tests\unit.php               # business rules, no database
C:\xampp\php\php.exe tests\unit.php férias        # filter by test name
C:\xampp\php\php.exe tests\smoke.php              # HTTP end-to-end against Apache
C:\xampp\php\php.exe bin\instalar.php --demo      # create database and demo accounts
```

The CLI prints a harmless `php_mysql.dll` startup warning on this machine (`-d display_startup_errors=0` hides it). `smoke.php` temporarily rewrites `.env` to use `payrollpro_teste`, which it drops and recreates; if a run is killed, restore `.env` from `.env.bak-teste`.

## Architecture

Root `.htaccess` rewrites everything into `public/`, the only web-reachable folder. `public/index.php` includes `config/geral.php` (global `$url`, `url()`, `asset()`, `e()`), then `app/Core/App.php` wires dependencies by hand, matches `config/rotas.php`, and enforces CSRF, login, role and forced password change before calling a controller. A new page needs a route with its access level (`publico`, `logado`, `rh`), a controller method and a view.

Layering: controllers → services → repositories (all SQL lives there, except login throttling in `AuthService` and the CLI installer). Rule classes (`Impostos`, `CalculadoraFolha`, `EspelhoPonto`, `AjustePonto`, `RegrasFerias`) take data and "now" as arguments and touch no database, which is what `tests/unit.php` relies on. Business-rule violations throw `RegraException`, whose message is shown to the user (`Controller::tentar`).

- Record-level authorization (own payslip or vacation only) is checked in the controller or service, not by the route.
- Writes that must not race (punch, vacation request and decision, adjustment) run in a transaction that first locks the user row (`UsuarioRepository::bloquear`).
- Vacation and payslip values are snapshotted (`salario_base`, `holerites.itens`), so salary changes do not rewrite history.
- Legal tables (INSS, IRRF, weekly working hours per EC 141/2026) are dated entries in `config/tabelas.php`: append, never edit old ones.
- Views must escape with `e()`. The CSP forbids inline `<script>`, `<style>` and `style=` attributes.
- Schema changes go in `database/schema.sql`; it only does `CREATE TABLE IF NOT EXISTS`, so existing databases need a manual `ALTER`.
