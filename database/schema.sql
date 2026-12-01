-- Fresh demo database: existing table structure, without sample accounts or DROP statements.
CREATE TABLE IF NOT EXISTS `account` (
  `AccountID` int NOT NULL AUTO_INCREMENT,
  `Username` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `Password` varbinary(255) DEFAULT NULL,
  `Wins` int DEFAULT NULL,
  `Losses` int DEFAULT NULL,
  PRIMARY KEY (`AccountID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `rounds` (
  `RoundID` int NOT NULL AUTO_INCREMENT,
  `AccountID` int DEFAULT NULL,
  `Outcome` varchar(4) COLLATE utf8mb4_general_ci NOT NULL,
  `PlayerChoice` varchar(8) COLLATE utf8mb4_general_ci NOT NULL,
  `ComputerChoice` varchar(8) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`RoundID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
