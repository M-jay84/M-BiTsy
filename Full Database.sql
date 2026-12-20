SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION';
START TRANSACTION;
SET time_zone = '+00:00';

-- --------------------------------------------------------
-- Table structure for table `addedrequests`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `addedrequests` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `requestid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- attachments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attachments` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `content_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `view_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `user_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `upload_date` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `filename` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `file_hash` varchar(50) NOT NULL DEFAULT '',
  `attach_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `content_type` varchar(10) NOT NULL DEFAULT 'post',
  `topicid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `content_id` (`content_id`),
  KEY `topicid` (`topicid`),
  KEY `file_hash` (`file_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- bans  (type: ip | email | domain)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `added` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `addedby` INT UNSIGNED NOT NULL DEFAULT 0,
    `comment` VARCHAR(200) NOT NULL DEFAULT '',
    `type` VARCHAR(16) NOT NULL DEFAULT 'ip',
    `first` VARCHAR(255) NOT NULL,
    `last` VARCHAR(45) DEFAULT NULL,

    PRIMARY KEY (`id`),
    KEY `type_first` (`type`, `first`),
    KEY `added` (`added`),
    KEY `addedby` (`addedby`)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- bonus
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bonus` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(50) NOT NULL DEFAULT '',
  `cost` decimal(10,1) UNSIGNED NOT NULL DEFAULT 0.0,
  `value` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `descr` varchar(100) NOT NULL DEFAULT '',
  `type` enum('traffic','invite','VIP','other','HnR') NOT NULL DEFAULT 'other',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `bonus` (`id`, `title`, `cost`, `value`, `descr`, `type`) VALUES
(1, '1GB Uploaded', '70.0', 1073741824, 'Exchange 70 points for 1 GB upload.', 'traffic'),
(2, '2 GB Uploaded', '100.0', 2147483648, 'Exchange 100 points for 2 GB upload.', 'traffic'),
(3, '5 GB Uploaded', '250.0', 5368709120, 'Exchange 250 points for 5 GB upload.', 'traffic'),
(4, '10 GB Uploaded', '500.0', 10737418240, 'Exchange 500 points for 10 GB upload.', 'traffic'),
(5, 'Invitations', '1000.0', 2, 'Exchange 1000 points to receive 2 Invites.', 'invite');

-- --------------------------------------------------------
-- Table structure for table `bookmarks`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `userid` int(10) NOT NULL DEFAULT 0,
  `targetid` int(10) NOT NULL DEFAULT 0,
  `type` varchar(10) NOT NULL DEFAULT 'torrent',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_target_type` (`userid`, `targetid`, `type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- categories
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL DEFAULT '',
  `sort_index` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(200) NOT NULL DEFAULT '',
  `subcat` char(3) NOT NULL DEFAULT 'no',
  `parent_cat` varchar(15) NOT NULL DEFAULT '',
  `sub_sort` char(3) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_cat-name` (`parent_cat`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`, `name`, `sort_index`, `image`, `subcat`, `parent_cat`, `sub_sort`) VALUES
(1, 'DVD', 1, 'fa-compact-disc', 'yes', 'Movies', '1'),
(2, 'Divx/Xvid', 2, 'fa-film', 'yes', 'Movies', '2'),
(3, 'SVCD/VCD', 3, 'fa-video', 'yes', 'Movies', '3'),
(4, 'Other', 4, 'fa-ellipsis-h', 'no', 'Movies', '4'),
(5, 'DVD', 5, 'fa-compact-disc', 'yes', 'TV', '5'),
(6, 'Divx/Xvid', 6, 'fa-film', 'yes', 'TV', '6'),
(7, 'SVCD/VCD', 7, 'fa-video', 'yes', 'TV', '7'),
(9, 'All', 9, 'fa-book-open', 'yes', 'Documentaries', '9'),
(10, 'PC', 10, 'fa-desktop', 'yes', 'Games', '10'),
(11, 'PS2', 11, 'fa-gamepad', 'yes', 'Games', '11'),
(12, 'PSP', 12, 'fa-mobile-alt', 'yes', 'Games', '12'),
(13, 'Xbox', 13, 'fa-gamepad', 'yes', 'Games', '13'),
(14, 'Xbox360', 14, 'fa-xbox', 'yes', 'Games', '14'),
(15, 'PS1', 15, 'fa-gamepad', 'yes', 'Games', '15'),
(16, 'Dreamcast', 16, 'fa-gamepad', 'yes', 'Games', '16'),
(17, 'Other', 20, 'fa-ellipsis-h', 'yes', 'Games', '20'),
(18, 'PC', 18, 'fa-desktop', 'yes', 'Apps', '18'),
(19, 'Mac', 19, 'fa-apple', 'yes', 'Apps', '19'),
(20, 'Linux', 20, 'fa-linux', 'yes', 'Apps', '20'),
(21, 'Other', 21, 'fa-ellipsis-h', 'yes', 'Apps', '21'),
(22, 'MP3', 22, 'fa-music', 'yes', 'Music', '22'),
(23, 'Lossless', 23, 'fa-compact-disc', 'yes', 'Music', '23'),
(24, 'DVD', 24, 'fa-compact-disc', 'yes', 'Music', '24'),
(25, 'Video', 25, 'fa-video', 'yes', 'Music', '25'),
(26, 'Radio', 26, 'fa-broadcast-tower', 'yes', 'Music', '26'),
(27, 'Other', 27, 'fa-ellipsis-h', 'yes', 'Music', '27'),
(28, 'All', 0, 'fa-dragon', 'yes', 'Anime', '28'),
(33, 'Emulation', 33, 'fa-microchip', 'yes', 'Other', '33'),
(34, 'PPC/PDA', 34, 'fa-mobile-alt', 'yes', 'Other', '34'),
(35, 'Sounds', 35, 'fa-volume-up', 'yes', 'Other', '35'),
(36, 'E-Books', 36, 'fa-book', 'yes', 'Other', '36'),
(37, 'Images', 37, 'fa-image', 'yes', 'Other', '37'),
(38, 'Mobile Phone', 38, 'fa-mobile', 'yes', 'Other', '38'),
(39, 'Extra Pars/Fills', 39, 'fa-puzzle-piece', 'yes', 'Other', '39'),
(40, 'Other', 40, 'fa-ellipsis-h', 'yes', 'Other', '40'),
(41, 'HD', 6, 'fa-tv', 'yes', 'TV', '6'),
(42, 'HD', 3, 'fa-hd-video', 'yes', 'Movies', '3'),
(43, 'PS3', 12, 'fa-playstation', 'yes', 'Games', '12'),
(44, 'Wii', 17, 'fa-gamepad', 'yes', 'Games', '17'),
(45, 'DS', 18, 'fa-mobile-alt', 'yes', 'Games', '18'),
(46, 'GameCube', 19, 'fa-gamepad', 'yes', 'Games', '19');

-- --------------------------------------------------------
-- clients
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clients` (
    `agent_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `agent_name` VARCHAR(200) NOT NULL DEFAULT '',
    `match_type` ENUM('peer_id', 'peer_prefix', 'user_agent') NOT NULL,
    `match_value` VARCHAR(255) NOT NULL,
    `hits` INT UNSIGNED NOT NULL DEFAULT 0,
    `blocked` TINYINT(1) NOT NULL DEFAULT 0,
    `comment` VARCHAR(200) NOT NULL DEFAULT '',
    `ins_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `addedby` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`agent_id`),
    UNIQUE KEY `match_signature` (`match_type`, `match_value`),
    KEY `blocked` (`blocked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- comments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `torrent` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `text` text DEFAULT NULL,
  `news` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `req` int(11) DEFAULT NULL,
  `ori_text` text DEFAULT NULL,
  `editedby` text DEFAULT NULL,
  `editedat` datetime DEFAULT NULL,
  `type` varchar(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user` (`user`),
  KEY `torrent` (`torrent`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- countries
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `countries` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `flagpic` varchar(50) DEFAULT NULL,
  `domain` char(3) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `countries` (`id`, `name`, `flagpic`, `domain`) VALUES
(1, 'Sweden', 'sweden.webp', 'SE'),
(2, 'United States of America', 'usa.webp', 'US'),
(3, 'Russia', 'russia.webp', 'RU'),
(4, 'Finland', 'finland.webp', 'FI'),
(5, 'Canada', 'canada.webp', 'CA'),
(6, 'France', 'france.webp', 'FR'),
(7, 'Germany', 'germany.webp', 'DE'),
(8, 'China', 'china.webp', 'CN'),
(9, 'Italy', 'italy.webp', 'IT'),
(10, 'Denmark', 'denmark.webp', 'DK'),
(11, 'Norway', 'norway.webp', 'NO'),
(12, 'United Kingdom', 'england.webp', 'UK'),
(13, 'Ireland', 'ireland.webp', 'IE'),
(14, 'Poland', 'poland.webp', 'PL'),
(15, 'Netherlands', 'netherlands.webp', 'NL'),
(16, 'Belgium', 'belgium.webp', 'BE'),
(17, 'Japan', 'japan.webp', 'JP'),
(18, 'Brazil', 'brazil.webp', 'BR'),
(19, 'Argentina', 'argentina.webp', 'AR'),
(20, 'Australia', 'australia.webp', 'AU'),
(21, 'New Zealand', 'newzealand.webp', 'NZ'),
(23, 'Spain', 'spain.webp', 'ES'),
(24, 'Portugal', 'portugal.webp', 'PT'),
(25, 'Mexico', 'mexico.webp', 'MX'),
(26, 'Singapore', 'singapore.webp', 'SG'),
(29, 'South Africa', 'southafrica.webp', 'ZA'),
(30, 'South Korea', 'southkorea.webp', 'KR'),
(31, 'Jamaica', 'jamaica.webp', 'JM'),
(32, 'Luxembourg', 'luxembourg.webp', 'LU'),
(33, 'Hong Kong', 'hongkong.webp', 'HK'),
(34, 'Belize', 'belize.webp', 'BZ'),
(35, 'Algeria', 'algeria.webp', 'DZ'),
(36, 'Angola', 'angola.webp', 'AO'),
(37, 'Austria', 'austria.webp', 'AT'),
(38, 'Yugoslavia', 'yugoslavia.webp', 'YU'),
(39, 'Western Samoa', 'westernsamoa.webp', 'WS'),
(40, 'Malaysia', 'malaysia.webp', 'MY'),
(41, 'Dominican Republic', 'dominicanrep.webp', 'DO'),
(42, 'Greece', 'greece.webp', 'GR'),
(43, 'Guatemala', 'guatemala.webp', 'GT'),
(44, 'Israel', 'israel.webp', 'IL'),
(45, 'Pakistan', 'pakistan.webp', 'PK'),
(46, 'Czech Republic', 'czechrep.webp', 'CZ'),
(47, 'Serbia', 'serbia.webp', 'YU'),
(48, 'Seychelles', 'seychelles.webp', 'SC'),
(49, 'Taiwan', 'taiwan.webp', 'TW'),
(50, 'Puerto Rico', 'puertorico.webp', 'PR'),
(51, 'Chile', 'chile.webp', 'CL'),
(52, 'Cuba', 'cuba.webp', 'CU'),
(53, 'Congo', 'congo.webp', 'CG'),
(54, 'Afghanistan', 'afghanistan.webp', 'AF'),
(55, 'Turkey', 'turkey.webp', 'TR'),
(56, 'Uzbekistan', 'uzbekistan.webp', 'UZ'),
(57, 'Switzerland', 'switzerland.webp', 'CH'),
(58, 'Kiribati', 'kiribati.webp', 'KI'),
(59, 'Philippines', 'philippines.webp', 'PH'),
(60, 'Burkina Faso', 'burkinafaso.webp', 'BF'),
(61, 'Nigeria', 'nigeria.webp', 'NG'),
(62, 'Iceland', 'iceland.webp', 'IS'),
(63, 'Nauru', 'nauru.webp', 'NR'),
(64, 'Slovenia', 'slovenia.webp', 'SI'),
(65, 'Albania', 'albania.webp', 'AL'),
(66, 'Turkmenistan', 'turkmenistan.webp', 'TM'),
(67, 'Bosnia Herzegovina', 'bosniaherzegovina.webp', 'BA'),
(68, 'Andorra', 'andorra.webp', 'AD'),
(69, 'Lithuania', 'lithuania.webp', 'LT'),
(70, 'India', 'india.webp', 'IN'),
(71, 'Netherlands Antilles', 'nethantilles.webp', 'AN'),
(72, 'Ukraine', 'ukraine.webp', 'UA'),
(73, 'Venezuela', 'venezuela.webp', 'VE'),
(74, 'Hungary', 'hungary.webp', 'HU'),
(75, 'Romania', 'romania.webp', 'RO'),
(76, 'Vanuatu', 'vanuatu.webp', 'VU'),
(77, 'Vietnam', 'vietnam.webp', 'VN'),
(78, 'Trinidad &amp; Tobago', 'trinidadandtobago.webp', 'TT'),
(79, 'Honduras', 'honduras.webp', 'HN'),
(80, 'Kyrgyzstan', 'kyrgyzstan.webp', 'KG'),
(81, 'Ecuador', 'ecuador.webp', 'EC'),
(82, 'Bahamas', 'bahamas.webp', 'BS'),
(83, 'Peru', 'peru.webp', 'PE'),
(84, 'Cambodia', 'cambodia.webp', 'KH'),
(85, 'Barbados', 'barbados.webp', 'BB'),
(86, 'Bangladesh', 'bangladesh.webp', 'BD'),
(87, 'Laos', 'laos.webp', 'LA'),
(88, 'Uruguay', 'uruguay.webp', 'UY'),
(89, 'Antigua Barbuda', 'antiguabarbuda.webp', 'AG'),
(90, 'Paraguay', 'paraguay.webp', 'PY'),
(92, 'Union of Soviet Socialist Republics', 'ussr.webp', 'SU'),
(93, 'Thailand', 'thailand.webp', 'TH'),
(94, 'Senegal', 'senegal.webp', 'SN'),
(95, 'Togo', 'togo.webp', 'TG'),
(96, 'North Korea', 'northkorea.webp', 'KP'),
(97, 'Croatia', 'croatia.webp', 'HR'),
(98, 'Estonia', 'estonia.webp', 'EE'),
(99, 'Colombia', 'colombia.webp', 'CO'),
(100, 'England', 'england.webp', 'GB'),
(101, 'Egypt', 'egypt.webp', 'EG'),
(102, 'Bulgaria', 'bulgaria.webp', 'BG');

-- --------------------------------------------------------
-- faq
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `faq` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `type` set('categ','item') NOT NULL DEFAULT 'item',
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `flag` set('0','1','2','3') NOT NULL DEFAULT '1',
  `categ` int(10) NOT NULL DEFAULT 0,
  `order` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `faq` (`id`, `type`, `question`, `answer`, `flag`, `categ`, `order`) VALUES
(1, 'categ', 'Site information', '', '1', 0, 1),
(2, 'categ', 'User information', '', '1', 0, 2),
(3, 'categ', 'Tracker statistics', '', '1', 0, 3),
(4, 'categ', 'Uploading', '', '1', 0, 4),
(5, 'categ', 'Downloading', '', '1', 0, 5),
(6, 'categ', 'Improving your download speed', '', '1', 0, 6),
(7, 'categ', 'Proxy connections', '', '1', 0, 7),
(8, 'categ', 'Connection and access problems', '', '1', 0, 8),
(9, 'categ', 'Further help', '', '1', 0, 9),
(10, 'item', 'What is BitTorrent, and how do I download files?', 'BitTorrent is a peer-to-peer file-sharing protocol. Instead of downloading a file from one server, your BitTorrent client downloads pieces from other users (peers) who are sharing the same torrent. Once you have downloaded pieces, your client can also share them with other peers.<p>To get started, install a reputable BitTorrent client, choose a torrent from the site and open the downloaded <code>.torrent</code> file in your client. Only download and share content that you are legally entitled to access.</p>For a more detailed introduction, see the <a href="https://www.btfaq.com/">BitTorrent FAQ and Guide</a>.', '1', 1, 1),
(13, 'item', 'I registered but did not receive the confirmation email. What should I do?', 'First, check your spam, junk and other filtered email folders. Make sure that you entered your email address correctly and allow a little time for the message to arrive.<p>If the message has not arrived, use the site''s account recovery or support options to request assistance. Do not repeatedly create new accounts. If you choose to delete the unconfirmed account and register again, be aware that the confirmation email may still fail to arrive if the address or mail provider is the cause of the problem.</p>If possible, try an email address from a different provider.', '1', 2, 1),
(14, 'item', 'I have forgotten my username or password. Can you send it to me?', 'Use the <a href="/account-recover">account recovery form</a> to recover your login details or reset your password. For security reasons, staff cannot tell you your existing password.', '1', 2, 2),
(16, 'item', 'Can I delete my account?', 'Accounts cannot currently be deleted by users themselves. Please contact a member of staff and ask them to review your request.', '1', 2, 4),
(17, 'item', 'How do I check my share ratio?', 'Open your <a href="/account">profile</a> and select your username to view your account statistics.<p>Your overall ratio is calculated using the total amount uploaded and downloaded by your account since joining the site. A torrent''s individual ratio relates only to the upload and download activity recorded for that particular torrent.</p><p>You may see one of two special values instead of a numerical ratio:</p><ul><li><strong>Inf.</strong> means infinity. You have uploaded data but have not downloaded any data, so a normal numerical ratio cannot be calculated.</li><li><strong>---</strong> means the ratio is not available because both uploaded and downloaded amounts are zero.</li></ul>', '1', 2, 5),
(18, 'item', 'Why is my IP address shown on my details page?', 'Your IP address and email address are private account information. They are visible to you and authorised site moderators, but are not displayed to ordinary members.', '1', 2, 6),
(19, 'item', 'I cannot log in. What should I try?', 'First, check that you are using the correct username and password and that your browser accepts cookies for this site. Clear the site''s cookies and cached data, close and reopen your browser, then try again.<p>If the problem continues, try a private browsing window or another browser. If you see an error message, include its exact wording when contacting staff. Do not share your password with anyone.</p>', '1', 2, 7),
(20, 'item', 'My IP address changes. Will I stay connected to the tracker?', 'You do not normally need a fixed IP address. Make sure you are logged in to the site before starting a torrent session. If your IP address changes while a torrent is running, the client can usually continue its peer connections and the tracker can continue receiving updates. If your statistics or active torrents do not update correctly, allow time for the next tracker update and contact staff if the problem persists.', '1', 2, 8),
(21, 'item', 'Why is my port shown as \"---\", and what does it mean?', 'The tracker has been unable to establish an incoming connection to your BitTorrent client. This commonly happens when a firewall, router or NAT configuration prevents incoming peer connections.<p>When this happens, you can still make outgoing connections to peers, but other peers may not be able to connect to you. If two peers are both unable to accept incoming connections, they may not be able to connect to each other. This can reduce the number of peers available to you and may affect download performance.</p><p>Check that your BitTorrent client is configured to use an incoming connection port, and allow that port through your computer''s firewall and router. If your router uses port forwarding, forward the correct port to the computer running the client. The exact steps depend on your router and firewall. Use the documentation supplied by their manufacturers for guidance.</p>', '1', 2, 1),
(27, 'item', 'Why are my tracker statistics not updating?', 'There are several possible reasons why statistics may appear delayed:<ul><li><strong>Tracker response delay:</strong> The tracker or server may be temporarily busy or unavailable. Leave your torrent client running and allow it to contact the tracker again.</li><li><strong>Client reporting:</strong> Your BitTorrent client may not have sent its latest update yet. Check the client''s tracker status for errors.</li><li><strong>Account or tracker restrictions:</strong> An account restriction may prevent activity from being accepted. If you believe this has happened in error, contact staff.</li></ul><p>Avoid repeatedly forcing manual tracker updates. This does not make statistics update faster and can place unnecessary load on the tracker.</p>', '1', 3, 1),
(28, 'item', 'What should I do to help keep my tracker statistics accurate?', 'Follow these recommendations:<ul><li>If a torrent you are downloading or seeding does not appear on your profile immediately, wait for the next tracker update before taking further action.</li><li>Close your BitTorrent client normally so it has an opportunity to send its final tracker update, including the stopped event.</li><li>If the tracker is temporarily unavailable, leave the torrent running if practical. When the tracker becomes available again, your client may be able to send the outstanding update.</li><li>Avoid repeatedly forcing tracker updates.</li></ul>', '1', 3, 2),
(29, 'item', 'Can I use any BitTorrent client?', 'The tracker is designed to accept reports from BitTorrent clients that correctly implement the protocol. However, we recommend using a reputable, maintained client and keeping it up to date.<p>Avoid the following older clients because they may not report correctly when a torrent is stopped or completed:</p><ul><li>BitTorrent++</li><li>Nova Torrent</li><li>TorrentStorm</li></ul><p>With these clients, some data may not be included in your final statistics, and a torrent may remain listed on your profile until the tracker times it out. We also recommend avoiding experimental, alpha or beta releases for normal use.</p>', '1', 3, 3),
(30, 'item', 'Why is the same torrent listed more than once on my profile?', 'If your BitTorrent client crashes, freezes or closes unexpectedly, the tracker may not receive its final update. When you restart the torrent, the client may identify the new session differently, so the tracker can temporarily show both the old and new sessions.<p>The old entry should disappear after the tracker''s session timeout. If it remains for an unusually long time, contact staff with the torrent name and the details shown on your profile.</p>', '1', 3, 4),
(31, 'item', 'Why is a torrent still listed on my profile after I have stopped or finished it?', 'Your client normally sends a final tracker update when you stop or complete a torrent. If the client closes unexpectedly, loses its connection or fails to send that update, the tracker may continue to show the session until its timeout expires.<p>Some older clients, including TorrentStorm and Nova Torrent, are known to have reporting problems. Use a maintained client and close it normally whenever possible.</p>', '1', 3, 5),
(32, 'item', 'Why are torrents I am not downloading shown on my profile?', 'The tracker may associate a torrent session with an account using the IP address that was most recently associated with that account on the site. If several people share one public IP address, for example through a home router, internet connection sharing or a proxy, a session started by another person may occasionally be associated with your account.<p>Under the tracker behaviour described here, torrents listed on your profile are included in your account statistics. If you see activity that you do not recognise, contact staff and explain that your connection may be shared. Do not assume that another member should be banned simply because you share an IP address.</p>', '2', 3, 6),
(34, 'item', 'How do NAT and Internet Connection Sharing affect tracker sessions?', 'When several computers use the same router or internet connection sharing (ICS), they normally appear to the outside world as one public IP address. This can affect how the tracker associates sessions with accounts.<p><strong>1. You are the only site user on the shared connection</strong></p><p>If you are the only member using that connection, use your own account consistently on your computers. For incoming peer connections, configure the router or gateway to forward the BitTorrent client''s incoming port to the correct computer. If several computers run clients, configure suitable, non-conflicting ports and forwarding rules for each one.</p><p><strong>2. Several site users share the same connection</strong></p><p>The tracker may associate a new torrent session with the account that most recently accessed the site from that public IP address. For example, one member may download a torrent file, another member may visit the site, and then the first member may start the torrent. The session could be associated with the second member.</p><p>This means that statistics can be mixed when several members share one public IP address. At present, the site cannot guarantee correct association in every shared-IP situation. Members using the same connection should coordinate their activity. Staff cannot be expected to ban another member simply because they share an IP address with you.</p>', '1', 3, 1),
(36, 'item', 'Why cannot I upload torrents?', 'Uploading is restricted to members who have been granted uploader permissions. If you would like to apply, read the uploader requirements below and contact a member of staff.', '1', 4, 1),
(37, 'item', 'What do I need to become an uploader?', 'Applicants should be able to provide releases that meet the following requirements:<ul><li>Include a proper NFO file where one is supplied with the release.</li><li>Be genuine scene releases. The existing site policy requires releases to be listed on <a href="https://www.nforce.com/">NFOrce</a>, except for music.</li><li>Be no more than seven (7) days old.</li><li>Include the files in their original format, normally the original release archives (often 14.3 MB RAR files).</li><li>Be seeded by you, or otherwise kept well-seeded, for at least 24 hours.</li><li>You should have an upload bandwidth of at least 2 Mbit/s.</li></ul><p>If you meet these requirements, contact an administrator through the <a href="/staff">staff page</a>. Explain your upload speed and the type of releases you intend to provide.</p><p>Write your application carefully. Applications should demonstrate that you understand the requirements and are making a genuine commitment. Meeting the listed criteria does not automatically guarantee uploader access.</p>', '1', 4, 2),
(39, 'item', 'How do I use files I have downloaded?', 'The files you download may need a suitable application or media player. The correct software depends on the file type and format. Check the file extension and use reputable software that supports it. Only open files from sources you trust, and keep your security software up to date.<p>For help identifying common video formats, see the <a href="/videoformats">video formats guide</a>.</p>', '1', 5, 1),
(40, 'item', 'What do CAM, TS, TC and SCR mean in movie releases?', 'These labels describe different types of video sources and recording quality. Their meaning can vary slightly between release groups. See the <a href="/videoformats">video formats guide</a> for an explanation of common release types.', '1', 5, 2),
(41, 'item', 'Why has an active torrent disappeared from the site?', 'There are several possible reasons:<ul><li>The torrent may have been removed because it did not comply with the site <a href="/rules">rules</a>.</li><li>The uploader or staff may have removed it because the release was faulty or unsuitable. A replacement may be uploaded if one is available.</li><li>Torrents are automatically deleted after 28 days, in accordance with the existing site policy.</li></ul>', '2', 5, 3),
(42, 'item', 'How do I resume a download or reseed a torrent?', 'Open the original <code>.torrent</code> file in your BitTorrent client. When asked where to save the data, select the folder that already contains the downloaded files.<p>Your client will check the existing data and download any missing pieces. If the files are complete and match the torrent, the client should begin seeding. Make sure you select the correct folder and do not overwrite or delete your existing files.</p>', '1', 5, 4),
(43, 'item', 'Why does my download sometimes stop near 99%?', 'A torrent is downloaded in pieces. Near the end, you may be missing only a small number of pieces, and fewer connected peers may have those particular pieces available. As a result, the download can slow down or appear to stop temporarily.<p>Check that your client is still connected to the tracker and peers, then give it time. If the torrent has no connected peer with the missing pieces, it may not complete until someone who has them reconnects.</p>', '1', 5, 5),
(44, 'item', 'What does \"a piece has failed a hash check\" mean?', 'Your BitTorrent client checks downloaded pieces against the hashes recorded in the torrent. If a piece does not match, the client rejects it and downloads that piece again. Occasional hash-check failures can happen and are not usually a cause for concern.<p>Most clients provide an option to ignore or ban peers that repeatedly send invalid data. If your client offers this option, enabling it can help prevent repeated problems with the same peer.</p>', '1', 5, 6),
(45, 'item', 'Why did I download more data than the torrent size?', 'Your client may receive pieces that fail their hash checks. Those pieces must be downloaded again, so the total amount of data received can be greater than the final size of the files.<p>See the FAQ entry about failed hash checks for more information. If your client offers an option to ignore peers that repeatedly send invalid data, consider enabling it.</p>', '1', 5, 7),
(46, 'item', 'Why do I get a \"Not authorised (xx h) - READ THE FAQ\" error?', 'The tracker applies a waiting period to some members when a new torrent is uploaded. The delay is based on your account''s overall ratio and total uploaded amount. The existing thresholds are shown below and have not been changed.<p>This restriction applies when either the ratio is below the listed value <strong>and/or</strong> your total upload is below the listed amount. If more than one condition applies, the longest waiting period for which you meet at least one condition is used.</p><table><thead><tr><th scope="col">Ratio below</th><th scope="col">And/or upload below</th><th scope="col">Waiting period</th></tr></thead><tbody><tr><td>0.50</td><td>5.0 GB</td><td>48 hours</td></tr><tr><td>0.65</td><td>6.5 GB</td><td>24 hours</td></tr><tr><td>0.80</td><td>8.0 GB</td><td>12 hours</td></tr><tr><td>0.95</td><td>9.5 GB</td><td>6 hours</td></tr></tbody></table><p>For example, a member who meets the condition for a 48-hour delay will have to wait 48 hours. The same rules also apply to newly registered accounts, so creating another account will not avoid the restriction.</p><p>The restriction is enforced by the tracker. Although the <code>.torrent</code> file itself may be available to download from the site, the tracker will not permit the restricted session to start until the waiting period has ended.</p><p><strong>Important:</strong> The waiting period applies to both downloading and seeding. If you obtain the files elsewhere while a delay is active, you will not be able to seed them through this tracker until the delay has expired.</p>', '3', 5, 8),
(47, 'item', 'Why does the tracker say \"Port xxxx is blacklisted\"?', 'The tracker has rejected the incoming port reported by your BitTorrent client because it is on the site''s blocked-port list. The list includes ports traditionally associated with peer-to-peer applications, including the following:<table><thead><tr><th scope="col">Application</th><th scope="col">Blocked port or range</th></tr></thead><tbody><tr><td>Direct Connect</td><td>411–413</td></tr><tr><td>Kazaa</td><td>1214</td></tr><tr><td>eDonkey</td><td>4662</td></tr><tr><td>Gnutella</td><td>6346–6347</td></tr><tr><td>BitTorrent</td><td>6881–6889</td></tr></tbody></table><p>The list may include additional ports. Configure your client to use an incoming port that is not blocked by the tracker. The existing recommendation is to choose a port in the range 49152–65535, subject to your operating system, router and firewall configuration. See the <a href="https://www.iana.org/assignments/service-names-port-numbers/service-names-port-numbers.xhtml">IANA port registry</a> for port information.</p><p>These are peer connection ports, not the port used by your client to contact the tracker. Changing the incoming peer port should not prevent your client from using other trackers. If your client uses one port for all torrents, configure that port. If it uses a range, make sure the range does not include blocked ports.</p><p>Remember to allow the selected port through your computer''s firewall and forward it through your router if necessary. Do not expose more ports than your client requires.</p>', '3', 5, 9),
(48, 'item', 'What does \"IOError - [Errno 13] Permission denied\" mean?', 'This is usually a file access problem on your own computer, rather than a tracker error. Your BitTorrent client is unable to open or write to one of the files it is using.<p>Possible causes include:</p><ul><li>Another instance of the BitTorrent client is still running and has the file open.</li><li>Your operating system or security software is preventing access to the download folder.</li><li>The file or folder is marked read-only, is being used by another application, or is on a drive that is unavailable.</li><li>The file system or storage device has a problem.</li></ul><p>Close any duplicate client processes, check the folder permissions and make sure the drive is available. Restarting your computer may help if a process has become stuck. If the problem continues, check the operating system''s disk and file-system diagnostics.</p>', '3', 5, 10),
(49, 'item', 'What does TTL mean on the browse page?', 'TTL means <strong>Time To Live</strong> and is shown in hours. It indicates the maximum time remaining before a torrent is due to be removed automatically by the tracker. A torrent may be removed sooner if it becomes inactive or is removed under the site''s rules.', '3', 5, 11),
(50, 'item', 'Should I start downloading a new torrent immediately?', 'Download speed depends on several factors, including the number of seeders and leechers, the availability of pieces, and the connection quality of the peers. A newly uploaded and very popular torrent can have many downloaders but relatively few seeders, which may result in slower speeds.<p>There is no guarantee that waiting will make a particular torrent faster. If a torrent is slow, check its seeder and leecher numbers, make sure your client is connected properly, and consider trying again later.</p><p>When you have finished downloading, continue seeding where possible. This helps other members obtain the files and improves the availability of the torrent.</p>', '1', 6, 1),
(51, 'item', 'Should I limit my upload speed?', 'Your upload speed can affect your download speed. Uploading helps other peers and may encourage them to share data with you. However, using all of your available upload bandwidth can leave too little capacity for connection acknowledgements and other network traffic, which may reduce overall performance.<p>A useful starting point is to set your client''s upload limit to around 80% of your measured maximum upload speed. This is a guideline, not a fixed rule: test your connection and adjust the setting until downloads and other internet activities work reliably.</p><p>If you run more than one BitTorrent client, or use your connection for other activities at the same time, remember that the upload limit may need to account for the combined traffic.</p>', '1', 6, 2),
(52, 'item', 'Should I limit the number of simultaneous connections?', 'Each peer connection uses resources on your computer and network equipment. A very high connection count can overload some computers, routers or firewalls, causing slow performance or dropped connections.<p>There is no single ideal setting for everyone. If you experience connection problems, try reducing the maximum number of connections and test the result. Older equipment may need lower limits than newer equipment.</p><p>Remember that connection limits may apply per torrent or across the whole client. If you run multiple clients, their combined connections count towards the load on your network.</p>', '1', 6, 3),
(53, 'item', 'Should I limit the number of simultaneous uploads?', 'The number of connections and the number of active uploads are different settings. A connection limit controls how many peers your client can communicate with. An upload limit controls how many peers your client sends data to at the same time.<p>The best upload-slot setting depends on your available upload bandwidth, client and network conditions. If too many peers are sharing a limited upload connection, each may receive data very slowly. Adjust the setting gradually and check the results.</p>', '1', 6, 4),
(54, 'item', 'Why is my download slow when I first start a torrent?', 'When you first join a torrent, your client may not yet have any complete pieces to share with other peers. It can take time to establish connections and obtain the first pieces. Your speed may improve as you receive data and become able to share pieces with others.<p>Speed also depends on the number of available seeders, the peers you connect to and the quality of their connections. Give the torrent some time, particularly if it has only recently been uploaded.</p>', '1', 6, 5),
(55, 'item', 'Why is browsing or gaming slow while I am downloading?', 'Your internet connection has a limited amount of bandwidth. A busy torrent can use much of your available download or upload capacity, leaving less bandwidth for browsing, online gaming, video calls and other activities.<p>Use your BitTorrent client''s speed limits to leave some bandwidth available for other applications. You may need to limit both download and upload speeds, depending on your connection. Make small adjustments and test what works best for your network.</p>', '1', 6, 6),
(56, 'item', 'What is a proxy server?', 'A proxy server acts as an intermediary between your device and another server. When you browse through a proxy, your browser sends its request to the proxy, which then makes the request to the website on your behalf.<p>Proxy configurations differ. Common terms include:</p><table><thead><tr><th scope="col">Type</th><th scope="col">Meaning</th></tr></thead><tbody><tr><td>Transparent</td><td>A proxy that may be used without you configuring it in your browser. Your network or internet provider may redirect traffic through it.</td></tr><tr><td>Explicit</td><td>A proxy that you configure directly in your browser or operating system.</td></tr><tr><td>Anonymous</td><td>A proxy that attempts not to disclose your original IP address to the destination website, although it may still identify itself as a proxy.</td></tr><tr><td>Highly anonymous</td><td>A proxy that attempts not to disclose either your original IP address or the fact that a proxy is being used.</td></tr><tr><td>Public</td><td>A proxy service available for use by the public. Its reliability, privacy and security may vary.</td></tr></tbody></table><p>These labels are not always used consistently. A proxy does not automatically make your connection private or secure. Avoid using unknown public proxies for account logins or other sensitive activity.</p>', '1', 7, 1),
(57, 'item', 'How can I tell whether I am using a proxy?', 'Check your browser, operating system and internet provider settings to see whether a proxy has been configured. Your network administrator or ISP may also be able to tell you whether your connection is routed through a proxy.<p>A proxy can affect the information a website receives about your connection. For example, some proxies pass the original client IP address in an HTTP header, while others do not. The tracker cannot reliably identify your original address if the proxy does not provide the information it needs.</p><p><strong>Why might my port show as \"---\" when I am not using a router or firewall?</strong></p><p>If the tracker sees the proxy''s IP address instead of your own, it may attempt to check the incoming port against the proxy rather than your computer. The check will fail because the proxy is not running your BitTorrent client. The tracker may therefore report your client as unconnectable.</p>', '1', 7, 2),
(58, 'item', 'Can I bypass my ISP''s proxy?', 'Whether you can use a different connection route depends on the restrictions and configuration of your ISP and network. Some providers require web traffic to pass through their own proxy or restrict which ports can be used.<p>If you believe a proxy is interfering with your connection, contact your ISP and ask whether it is required and whether they offer an alternative configuration. Do not use an unknown public proxy to access your account: public proxies may be unreliable and can expose your browsing activity or login information.</p><p>Using a proxy may also affect the IP address detected by the tracker and its ability to check incoming peer connections. Your client may consequently be reported as unconnectable.</p>', '1', 7, 3),
(59, 'item', 'How do I configure my BitTorrent client to use a proxy?', 'Proxy support depends on the BitTorrent client. Check the official documentation for your client to see whether it supports a proxy and which connection types it can route through it.<p>Configuring a proxy in your web browser does not necessarily configure your BitTorrent client. Browser proxy settings normally affect browser traffic only. If your client does not provide proxy settings, changing your browser settings will not route its peer connections through the proxy.</p><p>Be aware that proxy use can affect tracker connectivity and incoming peer connections.</p>', '1', 7, 4),
(60, 'item', 'Why cannot I register while using a proxy?', 'The site policy does not allow new accounts to be registered through a proxy connection. If you believe your connection has been identified as a proxy incorrectly, contact staff for advice.', '1', 7, 5),
(62, 'item', 'Could my IP address be blocked?', 'The site may block IP addresses associated with banned users or addresses included in the blocking data used by the site. A block may prevent you from logging in even if the website itself still loads.<p>If you believe your address has been blocked incorrectly, contact staff and provide the error message you receive. Staff will review the situation in accordance with the site''s policies. Do not attempt to evade a restriction by creating another account or using another person''s connection.</p>', '1', 8, 1),
(63, 'item', 'Could my ISP be blocking the site?', 'If you cannot reach the site, the cause may be a DNS, browser, device or general network problem rather than an intentional block by your ISP.<p>Try checking whether other websites work, restarting your router and checking that the site address has been entered correctly. If the problem affects only this site, contact your ISP and ask whether it can identify a connection or DNS issue.</p><p>If your ISP confirms that it blocks access to the site, you will need to discuss the restriction with them. A proxy connection may change how the tracker sees your IP address and can affect whether incoming peer connections are detected correctly.</p>', '1', 8, 2),
(65, 'item', 'I cannot find the answer to my question. Where can I get help?', 'You can ask for help in the <a href="/forums">forums</a>. Before posting, please follow these guidelines:<ul><li>Read this FAQ first and check whether your question has already been answered.</li><li>Read the forum announcements and pinned topics. They may contain newer information that has not yet been added to the FAQ.</li><li>Explain the problem clearly. Include the BitTorrent client and version you use, your operating system, relevant network details, the torrent involved and the exact error message, if there is one.</li><li>Do not post passwords, private account information or other sensitive details.</li><li>Be patient and polite. Clear, respectful questions are much easier for other members to answer.</li></ul><p>If your question concerns your account or private information, contact staff through the appropriate site support channel rather than posting those details publicly.</p>', '1', 9, 1);

-- --------------------------------------------------------
-- forumcats
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forumcats` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `sort` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- forum_forums
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forum_forums` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sort` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `name` varchar(60) NOT NULL DEFAULT '',
  `description` varchar(200) DEFAULT NULL,
  `minclassread` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `minclasswrite` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `guest_read` enum('yes','no') DEFAULT 'yes',
  `category` tinyint(2) NOT NULL DEFAULT 0,
  `sub` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- forum_posts
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forum_posts` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `topicid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `editedby` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `editedat` datetime DEFAULT NULL,
  `attachments` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `topicid` (`topicid`),
  KEY `userid` (`userid`),
  FULLTEXT KEY `body` (`body`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- forum_readposts
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forum_readposts` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `topicid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `lastpostread` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`),
  KEY `topicid` (`topicid`),
  UNIQUE KEY `userid_topicid` (`userid`,`topicid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- forum_topics
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `forum_topics` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `subject` varchar(90) DEFAULT NULL,
  `locked` enum('yes','no') NOT NULL DEFAULT 'no',
  `forumid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `lastpost` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `moved` enum('yes','no') NOT NULL DEFAULT 'no',
  `sticky` enum('yes','no') NOT NULL DEFAULT 'no',
  `views` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`),
  KEY `forumid` (`forumid`),
  KEY `subject` (`subject`),
  KEY `lastpost` (`lastpost`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `friends`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `friends` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `friendid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `friend` varchar(6) NOT NULL DEFAULT 'maybe',
  PRIMARY KEY (`id`),
  UNIQUE KEY `userfriend` (`userid`,`friendid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- groups
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `groups` (
  `group_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_id` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `level` varchar(50) NOT NULL DEFAULT '',
  `Color` varchar(7) NOT NULL DEFAULT '#856A00',
  `staff_page` enum('yes','no') NOT NULL DEFAULT 'no',
  `staff_public` enum('yes','no') NOT NULL DEFAULT 'no',
  `staff_sort` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `maxslots` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `groups` (`group_id`, `permission_id`, `level`, `Color`, `staff_page`, `staff_public`, `staff_sort`, `maxslots`) VALUES
(1, 1, 'Member', '#856A00', 'no', 'no', 7, 2),
(2, 2, 'Power User', '#BD8B00', 'no', 'no', 6, 4),
(3, 3, 'VIP', '#FF5E00', 'no', 'no', 5, 6),
(4, 4, 'Uploader', '#00ABA6', 'no', 'no', 4, 8),
(5, 5, 'Moderator', '#007F00', 'yes', 'yes', 3, 10),
(6, 6, 'Super Moderator', '#00C000', 'yes', 'yes', 2, 12),
(7, 7, 'Administrator', '#FF0000', 'yes', 'yes', 1, 14);

-- --------------------------------------------------------
-- guests
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `guests` (
  `ip` varchar(39) NOT NULL DEFAULT '',
  `time` decimal(20,0) UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY `IP` (`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- languages
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `languages` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `uri` varchar(200) NOT NULL DEFAULT '',
  `name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `languages` (`id`, `uri`, `name`) VALUES
(1, 'english', 'english');

-- --------------------------------------------------------
-- likes
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `likes` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `liked` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `reaction` varchar(20) NOT NULL DEFAULT '',
  `type` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_appreciation` (`user`, `liked`, `type`, `reaction`),
  KEY `user` (`user`),
  KEY `liked` (`liked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- log
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `log` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `added` datetime DEFAULT NULL,
  `txt` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `added` (`added`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- messages
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `messages` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `receiver` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `msg` text DEFAULT NULL,
  `unread` enum('yes','no') NOT NULL DEFAULT 'yes',
  `poster` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `subject` text NOT NULL,
  `location` enum('in','out','both','draft','template') NOT NULL DEFAULT 'in',
  `history` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `receiver` (`receiver`),
  KEY `sender` (`sender`),
  KEY `history` (`history`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- news
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `news` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `userid` int(11) NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `title` varchar(200) NOT NULL DEFAULT '',
  `body` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `added` (`added`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `news` (`id`, `userid`, `added`, `title`, `body`) VALUES
(1, 1, '2026-11-27 09:29:22', 'Welcome', 'Welcome To M-BiTsy');

-- --------------------------------------------------------
-- peers
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `peers` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `torrent` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `peer_id` varchar(40) NOT NULL DEFAULT '',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `port` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `downloaded` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `to_go` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `seeder` enum('yes','no') NOT NULL DEFAULT 'no',
  `started` datetime DEFAULT NULL,
  `last_action` datetime DEFAULT NULL,
  `connectable` enum('yes','no') NOT NULL DEFAULT 'yes',
  `client` varchar(60) NOT NULL DEFAULT '',
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `passkey` varchar(32) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `torrent_peer_id` (`torrent`,`peer_id`),
  KEY `torrent` (`torrent`),
  KEY `torrent_seeder` (`torrent`,`seeder`),
  KEY `last_action` (`last_action`),
  KEY `userid_seeder` (`userid`, `seeder`),
  KEY `torrent_last_action` (`torrent`, `last_action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- permissions
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
  `permission_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `permission_name` varchar(50) NOT NULL DEFAULT '',
  `view_torrents` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_torrents` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_torrents` enum('yes','no') NOT NULL DEFAULT 'no',
  `view_users` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_users` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_users` enum('yes','no') NOT NULL DEFAULT 'no',
  `view_news` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_news` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_news` enum('yes','no') NOT NULL DEFAULT 'no',
  `can_upload` enum('yes','no') NOT NULL DEFAULT 'no',
  `can_download` enum('yes','no') NOT NULL DEFAULT 'yes',
  `view_forum` enum('yes','no') NOT NULL DEFAULT 'yes',
  `edit_forum` enum('yes','no') NOT NULL DEFAULT 'no',
  `delete_forum` enum('yes','no') NOT NULL DEFAULT 'no',
  `control_panel` enum('yes','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `permissions` (`permission_id`, `permission_name`, `view_torrents`, `edit_torrents`, `delete_torrents`, `view_users`, `edit_users`, `delete_users`, `view_news`, `edit_news`, `delete_news`, `can_upload`, `can_download`, `view_forum`, `edit_forum`, `delete_forum`, `control_panel`) VALUES
(1, 'Standard', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'yes', 'yes', 'no', 'no', 'no'),
(2, 'Elevated', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'yes', 'yes', 'no', 'no', 'no'),
(3, 'VIP', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'yes', 'yes', 'no', 'no', 'no'),
(4, 'Uploader', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'no', 'no', 'yes', 'yes', 'yes', 'no', 'no', 'no'),
(5, 'Moderator', 'yes', 'yes', 'no', 'yes', 'yes', 'no', 'yes', 'yes', 'no', 'yes', 'yes', 'yes', 'yes', 'no', 'no'),
(6, 'Super Moderator', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes'),
(7, 'Administrator', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes', 'yes');

-- --------------------------------------------------------
-- ratings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ratings` (
  `torrent` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `user` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  PRIMARY KEY (`torrent`,`user`),
  KEY `user` (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- reports
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `addedby` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `votedfor` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `votedfor_xtra` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `type` enum('torrent','user','forum','comment','news','other','req') NOT NULL DEFAULT 'torrent',
  `reason` varchar(200) NOT NULL DEFAULT '',
  `dealtby` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `dealtwith` tinyint(1) NOT NULL DEFAULT 0,
  `complete` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `requests`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `requests` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `userid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `request` varchar(200) DEFAULT NULL,
  `descr` text NOT NULL,
  `added` datetime DEFAULT NULL,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `cat` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `filled` varchar(75) DEFAULT NULL,
  `filledby` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `comments` int(11) NOT NULL DEFAULT 0,
  `profilled` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `done` datetime DEFAULT NULL,
  `poster` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- rules
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL DEFAULT '',
  `text` text NOT NULL,
  `public` enum('yes','no') NOT NULL DEFAULT 'yes',
  `class` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `rules` (`id`, `title`, `text`, `public`, `class`) VALUES
(1, 'General rules - Breaking these rules can and will get you banned!', '- We are a English only site, so please only talk in english!\r\n\r\n- Keep your overall ratio at or above 0.5 at all times!\r\n\r\n- Do not defy the moderators expressed wishes!', 'yes', 0),
(2, 'General Forum Guidelines', '- No aggressive behaviour or flaming in the forums.\r\n- No trashing of other peoples topics (i.e. SPAM).\r\n- No language other than English in the forums.\r\n- No links to warez or crack sites in the forums.\r\n- No serials, CD keys, passwords or cracks in the forums.\r\n- No requesting if the release is over 7 days old.\r\n- No bumping... (All bumped threads will be deleted.)\r\n- No double posting. If you wish to post again, and yours is the last post in the thread please use the EDIT function,instead of posting a double.\r\n- Please ensure all questions are posted in the correct section!', 'yes', 0),
(3, 'Moderating Rules', '- The most important rule!; Use your better judgement!\r\n- Don''t defy another mod in public, instead send a PM or make a post in the "Site admin".\r\n- Be tolerant! give the user(s) a chance to reform.\r\n- Don''t act prematurely, Let the users make their mistake and THEN correct them.\r\n- Try correcting any "off topics" rather then closing the thread.\r\n- Move topics rather than locking / deleting them.\r\n- Be tolerant when moderating the Chit-chat section. (give them some slack)\r\n- If you lock a topic, Give a brief explanation as to why you''re locking it.\r\n- Before banning a user, Send him/her a PM and If they reply, put them on a 2 week trial.\r\n- Don''t ban a user until he or she has been a member for at least 4 weeks.\r\n- Always state a reason (in the user comment box) as to why the user is being banned.\r\n', 'no', 5);

-- --------------------------------------------------------
-- settings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `name` varchar(100) NOT NULL,
  `value` longtext DEFAULT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`name`, `value`, `type`) VALUES
('SITENAME', 'M-BiTsy', 'string'),
('SITEEMAIL', 'something@email.com', 'string'),
('SITE_SECRET', 'ea0b3fb4cd074531bf108798b329eadd', 'string'),
('SITE_ONLINE', '1', 'bool'),
('OFFLINEMSG', 'Site is down for a little while', 'string'),
('CHARSET', 'utf-8', 'string'),
('DEFAULTLANG', 'english', 'string'),
('DEFAULTTHEME', 'default', 'string'),
('ALLOWEXTERNAL', '1', 'bool'),
('PEER_LIMIT', '50', 'int'),
('ANNOUNCEINTERVAL', '600', 'int'),
('REQUESTSON', '1', 'bool'),
('MEMBERSONLY', '0', 'bool'),
('MEMBERSONLY_REDIRECT', '1', 'bool'),
('MEMBERSONLY_WAIT', '1', 'bool'),
('UPLOADERSONLY', '0', 'bool'),
('INVITEONLY', '0', 'bool'),
('ENABLEINVITES', '1', 'bool'),
('CONFIRMEMAIL', '0', 'bool'),
('ACONFIRM', '0', 'bool'),
('ACCOUNTMAX', '1', 'int'),
('MAXUSERS', '20000', 'int'),
('MAXUSERSINVITE', '50000', 'int'),
('SIGNUPTIMEOUT', '259200', 'int'),
('WELCOMEPM_MSG', 'Thank you for registering at our tracker! Please remember to keep your ratio at 1.00 or greater', 'string'),
('CAPTCHA_ON', '0', 'bool'),
('CAPTCHA_KEY', '', 'string'),
('CAPTCHA_SECRET', '', 'string'),
('CSRF_Token', '1', 'bool'),
('IPCHECK', '0', 'bool'),
('ANONYMOUSUPLOAD', '0', 'bool'),
('UPLOADRULES', 'You should also include a .nfo file wherever possible<br />Try to make sure your torrent is well-seeded for at least 24 hours<br />Do not re-release material that is still active', 'string'),
('IMAGEMAXFILESIZE', '524288', 'int'),
('ALLOWEDIMAGETYPES', '{"image/gif":".gif","image/jpeg":".jpg","image/jpg":".jpg","image/png":".png","image/webp":".webp"}', 'array'),
('ISURL', '["authorise/login","authorise/logout","authorise/signup","contact/view","recover/view","recover/confirm"]', 'array'),
('TORRENTTABLE_COLUMNS', 'category,name,dl,magnet,uploader,size,completed,seeders,leechers,health,external,added', 'string'),
('FORUMS', '1', 'bool'),
('FORUMS_GUESTREAD', '1', 'bool'),
('FORUMONINDEX', '1', 'bool'),
('LATESTFORUMPOSTONINDEX', '1', 'bool'),
('SHOUTBOX', '1', 'bool'),
('NEWSON', '1', 'bool'),
('DISCLAIMERON', '1', 'bool'),
('YOU_TUBE', '1', 'bool'),
('FORCETHANKS', '0', 'bool'),
('ALLOWLIKES', '1', 'bool'),
('_TMDBAPIKEY', '', 'string'),
('_TMDBLANG', 'en-US', 'string'),
('_TMDBswitch', '0', 'bool'),
('_OMDBAPIKEY', '', 'string'),
('_RAWGAPIKEY', '', 'string'),
('FREELEECHGBON', '0', 'bool'),
('FREELEECHGB', '8589934592', 'int'),
('CURRENCYSYMBOL', '£', 'string'),
('BONUSPERTIME', '0.1', 'float'),
('ADDBONUS', '3600', 'int'),
('CACHE_TYPE', 'disk', 'string'),
('MEMCACHE_HOST', 'localhost', 'string'),
('MEMCACHE_PORT', '11211', 'int'),
('AUTOCLEANINTERVAL', '600', 'int'),
('MAXDEADTORRENTTIMEOUT', '21600', 'int'),
('LOGCLEAN', '28', 'int'),
('mail_type', 'php', 'string'),
('mail_smtp_host', 'localhost', 'string'),
('mail_smtp_port', '25', 'int'),
('mail_smtp_ssl', '0', 'bool'),
('mail_smtp_auth', '0', 'bool'),
('mail_smtp_user', '', 'string'),
('mail_smtp_pass', '', 'string'),
('CLASS_WAIT', '1', 'int'),
('GIGSA', '1', 'int'),
('RATIOA', '0.5', 'float'),
('A_WAIT', '24', 'int'),
('GIGSB', '3', 'int'),
('RATIOB', '0.65', 'float'),
('B_WAIT', '12', 'int'),
('GIGSC', '5', 'int'),
('RATIOC', '0.8', 'float'),
('C_WAIT', '6', 'int'),
('GIGSD', '7', 'int'),
('RATIOD', '0.95', 'float'),
('D_WAIT', '2', 'int'),
('RATIOENABLE', '1', 'bool'),
('RATIOWARNENABLE', '1', 'bool'),
('RATIOWARNMINRATIO', '0.4', 'float'),
('RATIOWARN_MINGIGS', '4', 'int'),
('RATIOWARN_DAYSTOWARN', '14', 'int'),
('RATIOWARN_EXCLUDED', '[]', 'array'),
('RATIOWARN_STOP_DL', '1', 'bool'),
('HNR_ENABLED', '1', 'bool'),
('HNR_SEEDTIME', '172800', 'int'),
('HNR_MIN_RATIO', '0.0', 'float'),
('HNR_GRACE_HOURS', '6', 'int'),
('HNR_WARN_DAYS', '3', 'int'),
('HNR_WARN', '3', 'int'),
('HNR_STOP_DL', '5', 'int'),
('HNR_BAN', '10', 'int'),
('WARN_DLBAN_COUNT', '2', 'int'),
('WARN_BAN_COUNT', '3', 'int');

-- --------------------------------------------------------
-- shoutbox
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shoutbox` (
  `msgid` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user` varchar(50) NOT NULL DEFAULT '0',
  `message` text DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `userid` int(8) UNSIGNED NOT NULL DEFAULT 0,
  `staff` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`msgid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- snatched
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `snatched` (
  `sid` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tid` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `uid` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `start_time` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `upload_time` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `last_time` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `upload` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `download` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `completed` enum('0','1') NOT NULL DEFAULT '0',
  `hnr` enum('no','yes') NOT NULL DEFAULT 'no',
  `done` enum('yes','no') NOT NULL DEFAULT 'no',
  `last_event` varchar(20) NOT NULL DEFAULT '',
  `hitrun` datetime DEFAULT NULL,
  `hitrunwarn` enum('yes','pending','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`sid`),
  UNIQUE KEY `tid_uid` (`tid`,`uid`),
  KEY `completed` (`completed`),
  KEY `tid` (`tid`),
  KEY `uid` (`uid`),
  KEY `hnr_done` (`hnr`,`done`),
  KEY `completed_uid` (`completed`,`uid`),
  KEY `uid_tid` (`uid`, `tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `staffmessages`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `staffmessages` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `msg` text DEFAULT NULL,
  `subject` varchar(100) NOT NULL DEFAULT '',
  `answeredby` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `answered` tinyint(1) NOT NULL DEFAULT 0,
  `answer` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- stylesheets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stylesheets` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `uri` varchar(200) NOT NULL DEFAULT '',
  `name` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `stylesheets` (`id`, `uri`, `name`) VALUES
(1, 'default', 'Default'),
(2, 'new', 'New');

-- --------------------------------------------------------
-- tags
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tags` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(25) NOT NULL DEFAULT '',
  `colour` varchar(20) NOT NULL DEFAULT '#666666',
  `type` varchar(25) NOT NULL DEFAULT 'torrent',
  PRIMARY KEY (`id`),
  KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tags` (`id`, `name`, `colour`, `type`) VALUES
(1, 'horror', '#990000', 'torrent'),
(2, 'action', '#cc6600', 'torrent'),
(3, 'adventure', '#006600', 'torrent'),
(4, 'thriller', '#333399', 'torrent'),
(5, 'comedy', '#996600', 'torrent');

-- --------------------------------------------------------
-- tasks
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tasks` (
  `task` varchar(20) NOT NULL DEFAULT '',
  `last_time` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`task`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tasks` (`task`, `last_time`) VALUES
('cleanup', 0);

-- --------------------------------------------------------
-- tmdb
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tmdb` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `id_tmdb` int(10) NOT NULL DEFAULT 0,
  `title` varchar(200) DEFAULT NULL,
  `genre` varchar(200) DEFAULT NULL,
  `plot` text DEFAULT NULL,
  `actor` longtext DEFAULT NULL,
  `date` datetime DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `url` varchar(150) DEFAULT NULL,
  `trailer` varchar(100) DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `producer` varchar(200) DEFAULT NULL,
  `season` int(10) DEFAULT NULL,
  `episodes` int(10) DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `creator` varchar(200) DEFAULT NULL,
  `type` varchar(35) DEFAULT NULL,
  `torrentid` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `torrentid` (`torrentid`),
  KEY `id_tmdb` (`id_tmdb`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- torrenttag
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `torrenttag` (
  `torrent_id` int(10) UNSIGNED NOT NULL,
  `tag_id`     int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`torrent_id`, `tag_id`),
  KEY `tag_id` (`tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- torrentlang
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `torrentlang` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(30) NOT NULL DEFAULT '',
  `image` varchar(200) NOT NULL DEFAULT '',
  `sort_index` int(10) UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `torrentlang` (`id`, `name`, `image`, `sort_index`) VALUES
(1, 'English', 'england.gif', 1),
(2, 'French', 'france.gif', 1),
(3, 'German', 'germany.gif', 1),
(4, 'Italian', 'italy.gif', 1),
(5, 'Japanese', 'japan.gif', 1),
(6, 'Spanish', 'spain.gif', 1),
(7, 'Russian', 'russia.gif', 1);

-- --------------------------------------------------------
-- torrents
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `torrents` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `info_hash` varchar(40) DEFAULT NULL,
  `info_hash2` varchar(64) DEFAULT NULL,
  `name` varchar(200) NOT NULL DEFAULT '',
  `filename` varchar(200) NOT NULL DEFAULT '',
  `save_as` varchar(200) NOT NULL DEFAULT '',
  `descr` text NOT NULL,
  `image1` text DEFAULT NULL,
  `image2` text DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `category` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `added` datetime DEFAULT NULL,
  `type` enum('single','multi') NOT NULL DEFAULT 'single',
  `numfiles` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `comments` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `views` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `hits` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `times_completed` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `leechers` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `seeders` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_action` datetime DEFAULT NULL,
  `last_scrape` datetime DEFAULT NULL,
  `visible` enum('yes','no') NOT NULL DEFAULT 'yes',
  `banned` enum('yes','no') NOT NULL DEFAULT 'no',
  `owner` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `anon` enum('yes','no') NOT NULL DEFAULT 'no',
  `numratings` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ratingsum` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `nfo` enum('yes','no') NOT NULL DEFAULT 'no',
  `announce` varchar(200) NOT NULL DEFAULT '',
  `external` enum('yes','no') NOT NULL DEFAULT 'no',
  `torrentlang` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `freeleech` enum('0','1') NOT NULL DEFAULT '0',
  `tube` varchar(100) DEFAULT NULL,
  `tmdb` varchar(100) DEFAULT NULL,
  `imdb` varchar(100) DEFAULT NULL,
  `uplreq` enum('yes','no') DEFAULT 'no',
  `sticky` enum('yes','no') DEFAULT 'no',
  `vip` enum('yes','no') DEFAULT 'no',
  `announcelist` longtext DEFAULT NULL,
  `filelist` longtext DEFAULT NULL,
  `protocol` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `info_hash` (`info_hash`(20)),
  KEY `info_hash2` (`info_hash2`),
  KEY `owner` (`owner`),
  KEY `visible` (`visible`),
  KEY `category_visible` (`category`,`visible`),
  FULLTEXT KEY `name` (`name`),
  KEY `info_hash_full` (`info_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(40) NOT NULL DEFAULT '',
  `password` varchar(200) NOT NULL DEFAULT '',
  `secret` varchar(20) NOT NULL DEFAULT '',
  `email` varchar(80) NOT NULL DEFAULT '',
  `status` enum('pending','confirmed') NOT NULL DEFAULT 'pending',
  `added` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_access` datetime DEFAULT NULL,
  `editsecret` varchar(20) NOT NULL DEFAULT '',
  `privacy` enum('strong','normal','low') NOT NULL DEFAULT 'normal',
  `stylesheet` varchar(20) NOT NULL DEFAULT 'default',
  `language` varchar(20) NOT NULL DEFAULT 'english',
  `info` text DEFAULT NULL,
  `acceptpms` enum('yes','no') NOT NULL DEFAULT 'yes',
  `ip` varchar(39) NOT NULL DEFAULT '',
  `class` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `avatar` varchar(100) NOT NULL DEFAULT '',
  `uploaded` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `downloaded` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `title` varchar(30) NOT NULL DEFAULT '',
  `donated` int(5) UNSIGNED NOT NULL DEFAULT 0,
  `country` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `notifs` varchar(100) NOT NULL DEFAULT 'yes',
  `enabled` varchar(10) NOT NULL DEFAULT 'yes',
  `modcomment` text DEFAULT NULL,
  `gender` varchar(6) NOT NULL DEFAULT '',
  `client` varchar(25) NOT NULL DEFAULT '',
  `age` int(3) NOT NULL DEFAULT 0,
  `warned` char(3) NOT NULL DEFAULT 'no',
  `signature` varchar(200) NOT NULL DEFAULT '',
  `last_browse` int(11) NOT NULL DEFAULT 0,
  `forumbanned` char(3) NOT NULL DEFAULT 'no',
  `invited_by` int(10) NOT NULL DEFAULT 0,
  `invitees` varchar(100) NOT NULL DEFAULT '',
  `invites` smallint(5) NOT NULL DEFAULT 0,
  `invitedate` datetime DEFAULT NULL,
  `commentpm` enum('yes','no') NOT NULL DEFAULT 'yes',
  `passkey` varchar(32) NULL DEFAULT NULL,
  `page` text DEFAULT NULL,
  `team` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `tzoffset` int(4) DEFAULT 0,
  `hideshoutbox` enum('yes','no') NOT NULL DEFAULT 'no',
  `token` varchar(200) NOT NULL DEFAULT '',
  `seedbonus` decimal(10,1) NOT NULL DEFAULT 0.0,
  `vip` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
  `vipuntil` DATETIME DEFAULT NULL,
  `shoutboxpos` char(3) NOT NULL DEFAULT 'no',
  `downloadbanned` char(3) NOT NULL DEFAULT 'no',
  `hitruns` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `message_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ratiowarned` ENUM('yes','no') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `status_added` (`status`,`added`),
  KEY `ip` (`ip`),
  KEY `uploaded` (`uploaded`),
  KEY `downloaded` (`downloaded`),
  KEY `country` (`country`),
  KEY `class` (`class`),
  UNIQUE KEY `passkey` (`passkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- warnings
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `warnings` (
    `id` int(10) NOT NULL AUTO_INCREMENT,
    `userid` int(10) NOT NULL DEFAULT 0,
    `reason` varchar(200) NOT NULL DEFAULT '',
    `added` datetime DEFAULT NULL,
    `expiry` datetime DEFAULT NULL,
    `warnedby` int(10) NOT NULL DEFAULT 0,
    `type` varchar(10) NOT NULL DEFAULT '',
    `active` enum('yes','no') NOT NULL DEFAULT 'yes',

    PRIMARY KEY (`id`),
    KEY `userid` (`userid`),
    KEY `warning_lookup` (`userid`, `type`, `active`),
    KEY `warning_date` (`type`, `added`)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;