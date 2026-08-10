CREATE TABLE IF NOT EXISTS chat_messages (
    message_id INT(11) NOT NULL AUTO_INCREMENT,
    sender_user_id INT(11) NOT NULL,
    receiver_user_id INT(11) NOT NULL,
    message_text TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id),
    KEY idx_chat_sender (sender_user_id),
    KEY idx_chat_receiver (receiver_user_id),
    KEY idx_chat_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
