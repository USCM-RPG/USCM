-- Run before deploying player-created v3 characters (#87).
-- Disadvantages can push UnusedXP above 127, the tinyint limit.
ALTER TABLE uscm_characters MODIFY UnusedXP smallint DEFAULT 0;
