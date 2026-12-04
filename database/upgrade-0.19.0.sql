CREATE TABLE IF NOT EXISTS incoming_document_details (
 archive_id BIGINT UNSIGNED PRIMARY KEY,
 document_kind ENUM('invoice','credit_note') NOT NULL,
 type_code CHAR(3) NULL,
 original_reference VARCHAR(120) NULL,
 FOREIGN KEY(archive_id) REFERENCES incoming_xml_archive(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
