-- Add per-NIC Astra/WK2500 UDP v2 CBR outputs and LL-HLS support to streams,
-- ensure Unlimited Edge/Proxy default capacity, and register LL-HLS in output_formats.
ALTER TABLE `streams`
  ADD COLUMN IF NOT EXISTS `llhls_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `rtmp_output`;

ALTER TABLE `streams`
  ADD COLUMN IF NOT EXISTS `udp_push` MEDIUMTEXT DEFAULT NULL AFTER `external_push`;

INSERT IGNORE INTO `output_formats` (`access_output_id`, `output_name`, `output_key`, `output_ext`)
SELECT 4, 'LL-HLS', 'llhls', 'llhls'
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `output_formats` WHERE `output_key` = 'llhls'
);
