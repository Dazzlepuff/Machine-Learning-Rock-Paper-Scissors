-- Empty MySQL 8 schema. Use a fresh, dedicated database.
-- There are no user records, destructive statements or legacy credentials here.
CREATE TABLE Account (
    AccountID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Username VARCHAR(255) NOT NULL UNIQUE,
    Password VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    Wins INT NOT NULL DEFAULT 0,
    Losses INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE Rounds (
    RoundID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    AccountID INT NOT NULL,
    Outcome VARCHAR(4) NOT NULL,
    PlayerChoice VARCHAR(8) NOT NULL,
    ComputerChoice VARCHAR(8) NOT NULL,
    FOREIGN KEY (AccountID) REFERENCES Account(AccountID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
