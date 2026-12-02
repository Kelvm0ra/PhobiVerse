-- Run once to convert existing therapist SUDS values from 0-1 to 0-100.
ALTER TABLE therapist_sessions
    MODIFY suds_pre DECIMAL(5,2) NULL,
    MODIFY suds_peak DECIMAL(5,2) NULL,
    MODIFY suds_post DECIMAL(5,2) NULL;

UPDATE therapist_sessions
SET suds_pre = ROUND(suds_pre * 100, 2),
    suds_peak = ROUND(suds_peak * 100, 2),
    suds_post = ROUND(suds_post * 100, 2);
