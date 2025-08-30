-- Add documents table to store uploaded application documents

CREATE TABLE IF NOT EXISTS application_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL, -- 'transcript', 'cor', 'valid_id', 'income_proof', 'recommendation'
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    file_type VARCHAR(100) NOT NULL,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    INDEX idx_application_id (application_id),
    INDEX idx_document_type (document_type)
);

-- Add document columns to applications table for quick reference
ALTER TABLE applications 
ADD COLUMN has_transcript BOOLEAN DEFAULT FALSE,
ADD COLUMN has_cor BOOLEAN DEFAULT FALSE,
ADD COLUMN has_valid_id BOOLEAN DEFAULT FALSE,
ADD COLUMN has_income_proof BOOLEAN DEFAULT FALSE,
ADD COLUMN has_recommendation BOOLEAN DEFAULT FALSE,
ADD COLUMN documents_verified BOOLEAN DEFAULT FALSE,
ADD COLUMN documents_verified_at TIMESTAMP NULL,
ADD COLUMN documents_verified_by INT NULL,
ADD FOREIGN KEY (documents_verified_by) REFERENCES users(id);