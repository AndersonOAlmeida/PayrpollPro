CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    cpf CHAR(11) NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NULL,
    perfil ENUM('funcionario', 'rh') NOT NULL DEFAULT 'funcionario',
    cargo VARCHAR(80) NOT NULL DEFAULT '',
    salario DECIMAL(10,2) NOT NULL DEFAULT 0,
    dependentes TINYINT UNSIGNED NOT NULL DEFAULT 0,
    jornada_semanal TINYINT UNSIGNED NOT NULL DEFAULT 42,
    admissao DATE NOT NULL,
    controle_ponto_desde DATE NOT NULL,
    ferias_quitadas_ate DATE NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    trocar_senha TINYINT(1) NOT NULL DEFAULT 0,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS registros_ponto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    entrada DATETIME NULL,
    saida_intervalo DATETIME NULL,
    retorno_intervalo DATETIME NULL,
    saida DATETIME NULL,
    UNIQUE KEY um_por_dia (usuario_id, data),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ajustes_ponto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    ajustado_por INT UNSIGNED NOT NULL,
    antes TEXT NULL,
    depois TEXT NULL,
    motivo VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY por_usuario (usuario_id, data),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
    FOREIGN KEY (ajustado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ferias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    periodo_inicio DATE NOT NULL,
    inicio DATE NOT NULL,
    fim DATE NOT NULL,
    dias TINYINT UNSIGNED NOT NULL,
    abono_dias TINYINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('pendente', 'aprovada', 'recusada', 'cancelada') NOT NULL DEFAULT 'pendente',
    faltas SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    observacao VARCHAR(255) NOT NULL DEFAULT '',
    salario_base DECIMAL(10,2) NOT NULL,
    dependentes_base TINYINT UNSIGNED NOT NULL DEFAULT 0,
    decidido_por INT UNSIGNED NULL,
    decidido_em DATETIME NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY por_usuario (usuario_id, inicio),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS holerites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    competencia CHAR(7) NOT NULL,
    salario_base DECIMAL(10,2) NOT NULL,
    itens TEXT NOT NULL,
    bruto DECIMAL(10,2) NOT NULL,
    descontos DECIMAL(10,2) NOT NULL,
    liquido DECIMAL(10,2) NOT NULL,
    fgts DECIMAL(10,2) NOT NULL,
    aviso VARCHAR(500) NOT NULL DEFAULT '',
    gerado_por INT UNSIGNED NOT NULL,
    gerado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY um_por_competencia (usuario_id, competencia),
    FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_tentativas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chave CHAR(64) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY por_chave (chave, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
