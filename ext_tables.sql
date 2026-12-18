#
# Add keys for table 'tx_reintdownloadmanager_domain_model_download'
#
CREATE TABLE tx_reintdownloadmanager_domain_model_download
(
    KEY `sys_file_uid` (`sys_file_uid`)
);

#
# Downloads per day, "download" is the uid of the counter record.
# No TCA on purpose: the table is only written and read by the service DailyDownloads
#
CREATE TABLE tx_reintdownloadmanager_download_day
(
    download  int(11) unsigned NOT NULL,
    day       date NOT NULL,
    downloads int(11) unsigned DEFAULT '0' NOT NULL,

    PRIMARY KEY (download, day),
    KEY day (day)
);
