# PayrollPro

Sistema de RH: registro de ponto, férias e holerite. PHP 7.4+ (sem dependências externas), MySQL/MariaDB e Apache com `mod_rewrite`.

## Instalação local (XAMPP)

1. Inicie Apache e MySQL.
2. Copie `.env.example` para `.env` e ajuste o banco.
3. Instale o banco com dados de demonstração:

   ```powershell
   C:\xampp\php\php.exe bin\instalar.php --demo
   ```

4. Abra `http://localhost/PayrpollPro/`.

| Perfil | CPF | Senha |
|---|---|---|
| RH | 111.444.777-35 | Demo@2026 |
| Funcionário | 529.982.247-25 | Demo@2026 |

## Produção

1. Envie o projeto e crie um `.env` com um usuário de banco **próprio e com senha** (não use `root`), `APP_DEBUG=false` e `APP_ALLOWED_HOSTS=seu-dominio`.
2. Não use `--demo`. Crie o primeiro acesso de RH (a senha provisória é exibida uma vez):

   ```bash
   php bin/instalar.php --admin-nome="Nome" --admin-email=rh@empresa.com --admin-cpf=00000000000
   ```

3. O ideal é apontar o `DocumentRoot` para `public/`. Se não for possível, o `.htaccess` da raiz já encaminha tudo para lá (exige `AllowOverride All`).
4. Dê permissão de escrita em `storage/logs/` e use HTTPS.

A URL base (`$url`, em `config/geral.php`) é detectada a cada requisição: localhost, subpasta, domínio próprio, HTTP ou HTTPS. Atrás de proxy, informe o IP dele em `APP_TRUSTED_PROXIES`.

## Migrar dados da versão antiga

Se o banco `payrollpro` da primeira versão existir, `php bin/instalar.php --migrar=payrollpro` copia usuários e marcações (a origem só é lida). Os usuários entram **inativos**: o RH completa CPF, salário e senha. O dump antigo está no histórico do git (`git show master:backup/payrollpro.sql`).

## Estrutura

```
public/        única pasta acessível pela web (front controller e assets)
config/        geral.php (URL e ambiente), rotas.php, tabelas.php (INSS, IRRF, jornada)
app/Core       roteador, requisição, resposta, sessão, banco, view
app/Controllers
app/Models
app/Repositories   SQL
app/Services       regras de negócio
app/Views
bin/instalar.php
database/schema.sql
tests/
```

## Testes

```powershell
C:\xampp\php\php.exe tests\unit.php          # regras de negócio, sem banco
C:\xampp\php\php.exe tests\unit.php férias   # só os testes cujo nome contém "férias"
C:\xampp\php\php.exe tests\smoke.php         # ponta a ponta; usa o banco payrollpro_teste
```

## Manutenção das tabelas legais

Quando sair uma nova tabela, **acrescente** um item em `config/tabelas.php` com a data de vigência. Em 30/12/2026 a portaria do INSS de 2027 ainda não havia sido publicada: a folha de 2027 usa a de 2026 e mostra um aviso até ela ser cadastrada.

## Limitações conhecidas

- O cálculo de folha é simplificado: não inclui horas extras, adicionais, benefícios, pensão, 13º nem rescisão, e não soma as bases de férias e salário do mesmo mês.
- O saldo de horas é informativo e não altera o holerite.
- Considera jornada de segunda a sexta e apenas feriados nacionais (incluindo Sexta-feira Santa).
- Não há recuperação de senha por e-mail: o RH define uma senha provisória.
- Não é um sistema de ponto homologado (Portaria MTP nº 671/2021).
