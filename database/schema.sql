-- Skema e bazës së të dhënave për sistemin e klinikës (MySQL 8)
CREATE DATABASE IF NOT EXISTS klinika CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE klinika;

-- ---------- Pjesa e përbashkët ----------
CREATE TABLE perdorues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emri_perdoruesit VARCHAR(50) NOT NULL UNIQUE,
    fjalekalimi_hash VARCHAR(255) NOT NULL,
    roli VARCHAR(20) NOT NULL DEFAULT 'recepsionist'
) ENGINE=InnoDB;

CREATE TABLE pacient (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emri VARCHAR(60) NOT NULL,
    mbiemri VARCHAR(60) NOT NULL,
    telefoni VARCHAR(30) NOT NULL,
    email VARCHAR(120) NOT NULL DEFAULT '',
    numri_personal VARCHAR(20) NOT NULL UNIQUE,
    data_lindjes DATE NOT NULL,
    ka_sigurim TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------- Moduli Terminet ----------
CREATE TABLE specializim (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emri VARCHAR(80) NOT NULL UNIQUE,
    pershkrimi VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE mjek (
    id INT AUTO_INCREMENT PRIMARY KEY,
    emri VARCHAR(60) NOT NULL,
    mbiemri VARCHAR(60) NOT NULL,
    telefoni VARCHAR(30) NOT NULL,
    email VARCHAR(120) NOT NULL DEFAULT '',
    numri_licences VARCHAR(30) NOT NULL UNIQUE,
    data_punesimit DATE NOT NULL,
    specializim_id INT NOT NULL,
    FOREIGN KEY (specializim_id) REFERENCES specializim(id)
) ENGINE=InnoDB;

CREATE TABLE orar_pune (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mjek_id INT NOT NULL,
    dita TINYINT NOT NULL COMMENT '1 = e hënë ... 7 = e diel',
    ora_fillimit TIME NOT NULL,
    ora_mbarimit TIME NOT NULL,
    FOREIGN KEY (mjek_id) REFERENCES mjek(id)
) ENGINE=InnoDB;

CREATE TABLE termin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pacient_id INT NOT NULL,
    mjek_id INT NOT NULL,
    data DATE NOT NULL,
    ora_fillimit TIME NOT NULL,
    kohezgjatja INT NOT NULL,
    arsyeja VARCHAR(255) NOT NULL DEFAULT '',
    statusi VARCHAR(20) NOT NULL,
    FOREIGN KEY (pacient_id) REFERENCES pacient(id),
    FOREIGN KEY (mjek_id) REFERENCES mjek(id),
    INDEX idx_termin_mjek_data (mjek_id, data)
) ENGINE=InnoDB;

-- ---------- Moduli Faturimi ----------
CREATE TABLE sherbim (
    id INT AUTO_INCREMENT PRIMARY KEY,
    specializim_id INT NOT NULL,
    emri VARCHAR(100) NOT NULL,
    cmimi_baze DECIMAL(10,2) NOT NULL,
    kohezgjatja INT NOT NULL,
    eshte_baze TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (specializim_id) REFERENCES specializim(id)
) ENGINE=InnoDB;

CREATE TABLE fature (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numri VARCHAR(20) NOT NULL UNIQUE,
    termin_id INT NOT NULL UNIQUE,
    pacient_id INT NOT NULL,
    data_leshimit DATE NOT NULL,
    lloji_cmimit VARCHAR(20) NOT NULL,
    totali DECIMAL(10,2) NOT NULL,
    statusi VARCHAR(25) NOT NULL,
    FOREIGN KEY (termin_id) REFERENCES termin(id),
    FOREIGN KEY (pacient_id) REFERENCES pacient(id)
) ENGINE=InnoDB;

CREATE TABLE ze_fature (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fature_id INT NOT NULL,
    sherbim_id INT NOT NULL,
    sasia INT NOT NULL,
    cmimi_njesi DECIMAL(10,2) NOT NULL,
    zbritja DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (fature_id) REFERENCES fature(id) ON DELETE CASCADE,
    FOREIGN KEY (sherbim_id) REFERENCES sherbim(id)
) ENGINE=InnoDB;

CREATE TABLE pagese (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fature_id INT NOT NULL,
    data DATETIME NOT NULL,
    shuma DECIMAL(10,2) NOT NULL,
    menyra VARCHAR(20) NOT NULL,
    FOREIGN KEY (fature_id) REFERENCES fature(id)
) ENGINE=InnoDB;
