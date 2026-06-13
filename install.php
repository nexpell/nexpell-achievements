<?php
if (!function_exists('safe_query')) {
    die('Access denied');
}

global $_database, $plugin;

$modulname = 'achievements';
$version = isset($plugin['version']) ? (string)$plugin['version'] : ($version ?? '1.0.4');
$pluginName = 'Achievements';
$pluginPath = 'includes/plugins/achievements/';

if (!function_exists('achievements_sql')) {
    function achievements_sql($value): string
    {
        return escape((string)$value);
    }
}

// Failsafe: ensure admin log table exists before any reads.
safe_query("CREATE TABLE IF NOT EXISTS plugins_achievements_admin_log (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  admin_id int(11) NOT NULL,
  log_type enum('manual_award','bonus_points') NOT NULL,
  related_id int(11) DEFAULT NULL COMMENT 'Fuer achievement_id bei manual_award',
  value int(11) DEFAULT NULL COMMENT 'Fuer die Punktzahl bei bonus_points',
  timestamp datetime DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) DEFAULT CHARSET=utf8mb4;");

## CREATE TABLES #################################################################

safe_query("CREATE TABLE IF NOT EXISTS plugins_achievements (
  id int(11) NOT NULL AUTO_INCREMENT,
  category_id int(11) NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL,
  description text NOT NULL,
  type enum('level','points','role','activity_count','category_points','registration_time','bonus_points','manual') NOT NULL DEFAULT 'level',
  trigger_value varchar(255) NOT NULL,
  trigger_condition varchar(255) DEFAULT NULL,
  image varchar(255) NOT NULL,
  is_standalone tinyint(1) NOT NULL DEFAULT 0,
  sort_order int(11) NOT NULL DEFAULT 0,
  show_in_overview tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = wird angezeigt, 0 = wird verborgen',
  allow_html tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) DEFAULT CHARSET=utf8mb4;");

safe_query("CREATE TABLE IF NOT EXISTS plugins_achievements_categories (
  id int(11) NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL,
  description text DEFAULT NULL,
  PRIMARY KEY (id)
) DEFAULT CHARSET=utf8mb4;");

safe_query("CREATE TABLE IF NOT EXISTS plugins_achievements_admin_log (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  admin_id int(11) NOT NULL,
  log_type enum('manual_award','bonus_points') NOT NULL,
  related_id int(11) DEFAULT NULL COMMENT 'Fuer achievement_id bei manual_award',
  value int(11) DEFAULT NULL COMMENT 'Fuer die Punktzahl bei bonus_points',
  timestamp datetime DEFAULT current_timestamp(),
  PRIMARY KEY (id)
) DEFAULT CHARSET=utf8mb4;");

safe_query("CREATE TABLE IF NOT EXISTS plugins_achievements_settings (
  setting_key varchar(255) NOT NULL DEFAULT '',
  setting_value text NOT NULL,
  PRIMARY KEY (setting_key)
) DEFAULT CHARSET=utf8mb4;");

## INSERT DEFAULT ACHIEVEMENTS ##################################################

safe_query("INSERT IGNORE INTO `plugins_achievements` (`id`, `category_id`, `name`, `description`, `type`, `trigger_value`, `trigger_condition`, `image`, `is_standalone`, `sort_order`, `show_in_overview`, `allow_html`) VALUES
(1, 0, 'Admin', '{clan_name} Admin', 'role', 'Admin', '', 'admin.png', 1, 0, 1, 0),
(2, 0, 'VIP', 'VIP User', 'manual', '', '', 'vip.png', 0, 0, 0, 0),
(3, 0, 'Punkteregen', 'Ein Admin hat es gut mit dir gemeint und dir {points} Punkte geschenkt.', 'bonus_points', '1', '', 'sternenregen.png', 0, 0, 0, 0),
(4, 3, 'Moderator', 'Moderator', 'role', 'Moderator', '', 'moderator.png', 1, 0, 1, 0),
(5, 1, 'Anfaenger', 'Du hast Level 5 erreicht', 'level', '5', '', 'anfaenger.png', 0, 0, 1, 0),
(6, 1, 'Fortgeschrittener', 'Du hast Level 25 erreicht', 'level', '25', '', 'fortgeschrittener.png', 0, 0, 1, 0),
(7, 1, 'Erfahrener', 'Du hast Level 50 erreicht', 'level', '50', '', 'erfahrener.png', 0, 0, 1, 0),
(8, 1, 'Legendaer', 'Du hast Level 100 erreicht', 'level', '100', '', 'legendaer.png', 0, 0, 1, 0),
(9, 4, 'Schreiberling', 'Du hast deine ersten fuenf Artikel verfasst', 'activity_count', '5', 'Artikel', 'articles_bronze.png', 0, 0, 1, 0),
(10, 4, 'Author', 'Du hast 25 Artikel geschrieben', 'activity_count', '25', 'Artikel', 'articles_silver.png', 0, 0, 1, 0),
(11, 4, 'Bestseller Schreiber', 'Du hast 75 Artikel verfasst', 'activity_count', '75', 'Artikel', 'articles_gold.png', 0, 0, 1, 0),
(12, 4, 'Festplattenbelaster', 'Du hast 25 Dateien heruntergeladen', 'activity_count', '25', 'Downloads', 'downloads_bronze.png', 0, 0, 1, 0),
(13, 4, 'Terabyteejaeger', 'Du hast 75 Dateien heruntergeladen', 'activity_count', '75', 'Downloads', 'downloads_gold.png', 0, 0, 1, 0),
(14, 4, 'Aktiver Poster', 'Du hast 15 Forumbeitraege geschrieben', 'activity_count', '15', 'Forum', 'forum_bronze.png', 0, 0, 1, 0),
(15, 4, 'Gehoert zum Inventar', 'Du hast 50 Forumposts geschrieben', 'activity_count', '50', 'Forum', 'forum_silver.png', 0, 0, 1, 0),
(16, 4, 'Forumlegende', 'Du hast 100 Forumposts geschrieben', 'activity_count', '100', 'Forum', 'forum_gold.png', 0, 0, 1, 0),
(17, 4, 'Interessent', 'Du hast 15 Kommentare geschrieben', 'activity_count', '15', 'Kommentare', 'comments_bronze.png', 0, 0, 1, 0),
(18, 4, 'Diskussionsfreudig', 'Du hast 50 Kommentare geschrieben', 'activity_count', '50', 'Kommentare', 'comments_silver.png', 0, 0, 1, 0),
(19, 4, 'Immer am Start', 'Du hast 100 Kommentare geschrieben', 'activity_count', '100', 'Kommentare', 'comments_gold.png', 0, 0, 1, 0),
(20, 4, 'Daumenzuecker', 'Du hast 20 Likes vergeben', 'activity_count', '20', 'Likes', 'likes_bronze.png', 0, 0, 1, 0),
(21, 4, 'Die ganze Hand', 'Du hast 75 Likes vergeben', 'activity_count', '75', 'Likes', 'likes_gold.png', 0, 0, 1, 0),
(22, 2, 'Sammler', 'Du hast 2500 Punkte gesammelt', 'points', '2500', '', 'sammler.png', 1, 0, 1, 0),
(23, 2, 'Schatzjaeger', 'Du hast im Forum 5000 Punkte verdient', 'category_points', '5000', 'Forum', 'treasure.png', 1, 0, 1, 0),
(24, 4, 'Flash', 'Du bist ein Jahr dabei', 'registration_time', '1', 'years', 'flash.png', 1, 0, 1, 0),
(25, 2, 'Seltener Diamant', 'Du hast 50000 Punkte gesammelt', 'points', '50000', '', 'diamant_selten.png', 1, 0, 1, 0),
(26, 4, 'Designer', 'Designer', 'role', 'Designer', '', 'designer.png', 0, 0, 1, 0);");

safe_query("INSERT IGNORE INTO plugins_achievements_categories (id, name, description) VALUES
(2, 'Level', 'Hier kommen die Level Achievements rein'),
(3, 'Punkte', 'Hier kommen die Punkte Achievements rein'),
(4, 'Rollen', 'Achievements zu Rollen');");

safe_query("INSERT IGNORE INTO plugins_achievements_settings (setting_key, setting_value) VALUES
('admin_bonus_award_limit', '1'),
('custom_locked_icon', 'locked.png'),
('hide_locked_icon', 'no'),
('max_bonus_points', '2000'),
('points_per_level', '100'),
('weight_Artikel', '5'),
('weight_Clan-Regeln', '5'),
('weight_Downloads', '2'),
('weight_Forum', '2'),
('weight_Forum-Likes', '3'),
('weight_Forum-Posts', '3'),
('weight_Forum-Themen', '5'),
('weight_Kommentare', '2'),
('weight_Likes', '2'),
('weight_Links', '5'),
('weight_Logins', '2'),
('weight_News', '5'),
('weight_Partners', '5'),
('weight_Ratings', '5'),
('weight_Sponsoren', '5'),
('weight_ToDo', '3');");

## PLUGIN SYSTEM SETTINGS #######################################################

$pluginRes = safe_query("SELECT pluginID FROM settings_plugins WHERE modulname = 'achievements' LIMIT 1");
if ($pluginRes && ($pluginRow = mysqli_fetch_assoc($pluginRes))) {
    safe_query("UPDATE settings_plugins SET
        admin_file = 'admin_achievements',
        activate = 1,
        author = 'Fjolnd',
        website = 'https://www.nexpell.de',
        index_link = 'achievements',
        hiddenfiles = '',
        version = '" . achievements_sql($version) . "',
        path = '" . achievements_sql($pluginPath) . "',
        status_display = 1,
        plugin_display = 1,
        widget_display = 1,
        delete_display = 1,
        sidebar = 'activated'
        WHERE pluginID = " . (int)$pluginRow['pluginID'] . "
    ");
} else {
    safe_query("INSERT INTO settings_plugins
        (modulname, admin_file, activate, author, website, index_link, hiddenfiles, version, path, status_display, plugin_display, widget_display, delete_display, sidebar)
    VALUES
        ('achievements', 'admin_achievements', 1, 'Fjolnd', 'https://www.nexpell.de', 'achievements', '', '" . achievements_sql($version) . "', '" . achievements_sql($pluginPath) . "', 1, 1, 1, 1, 'activated')
    ");
}

safe_query("
    INSERT IGNORE INTO `settings_plugins_lang`
        (`content_key`, `language`, `content`, `modulname`, `updated_at`)
    VALUES
        ('plugin_name_achievements', 'de', 'Achievements', 'achievements', NOW()),
        ('plugin_name_achievements', 'en', 'Achievements', 'achievements', NOW()),
        ('plugin_name_achievements', 'it', 'Achievements', 'achievements', NOW()),
        ('plugin_info_achievements', 'de', 'Das Achievements Plugin erweitert Nexpell um ein flexibles Belohnungs- und Auszeichnungssystem.
Benutzer erhalten automatisch oder manuell vergebene Errungenschaften (Badges) fuer bestimmte Aktivitaeten, Meilensteine oder besondere Leistungen.', 'achievements', NOW()),
        ('plugin_info_achievements', 'en', 'The Achievements plugin extends Nexpell with a flexible reward and recognition system.
Users receive automatically or manually assigned achievements (badges) for specific activities, milestones, or special accomplishments.', 'achievements', NOW()),
        ('plugin_info_achievements', 'it', 'Il plugin Achievements estende Nexpell con un sistema flessibile di premi e riconoscimenti.
Gli utenti ricevono automaticamente o manualmente risultati (badge) per attivita specifiche, traguardi o prestazioni speciali.', 'achievements', NOW())
    ON DUPLICATE KEY UPDATE
        content = VALUES(content),
        modulname = VALUES(modulname),
        updated_at = VALUES(updated_at)
");

## NAVIGATION ###################################################################

$linkID = 0;
$linkRes = safe_query("
    SELECT linkID
    FROM navigation_dashboard_links
    WHERE modulname = 'achievements'
    ORDER BY linkID ASC LIMIT 1
");
if ($linkRes && ($linkRow = mysqli_fetch_assoc($linkRes))) {
    $linkID = (int) ($linkRow['linkID'] ?? 0);
    safe_query("
        UPDATE navigation_dashboard_links SET
            catID = 3,
            url = 'admincenter.php?site=admin_achievements',
            sort = 1
        WHERE linkID = " . $linkID . "
    ");
} else {
    safe_query("
        INSERT INTO `navigation_dashboard_links`
            (`catID`, `modulname`, `url`, `sort`)
        VALUES
            (3, 'achievements', 'admincenter.php?site=admin_achievements', 1)
    ");
    $linkID = (int)mysqli_insert_id($_database);
}
if ($linkID > 0) {
    safe_query("
        INSERT IGNORE INTO `navigation_dashboard_lang`
            (`content_key`, `language`, `content`, `modulname`, `updated_at`)
        VALUES
            ('nav_link_{$linkID}', 'de', 'Errungenschaften', 'achievements', NOW()),
            ('nav_link_{$linkID}', 'en', 'Achievements', 'achievements', NOW()),
            ('nav_link_{$linkID}', 'it', 'Risultati', 'achievements', NOW())
        ON DUPLICATE KEY UPDATE
            content = VALUES(content),
            modulname = VALUES(modulname),
            updated_at = VALUES(updated_at)
    ");
}

$snavID = 0;
$snavRes = safe_query("
    SELECT snavID
    FROM navigation_website_sub
    WHERE modulname = 'achievements'
    ORDER BY snavID ASC LIMIT 1
");
if ($snavRes && ($snavRow = mysqli_fetch_assoc($snavRes))) {
    $snavID = (int) ($snavRow['snavID'] ?? 0);
    safe_query("
        UPDATE navigation_website_sub SET
            mnavID = 3,
            url = 'index.php?site=achievements',
            sort = 1,
            indropdown = 1,
            last_modified = NOW()
        WHERE snavID = " . $snavID . "
    ");
} else {
    safe_query("
        INSERT INTO `navigation_website_sub`
            (`mnavID`, `modulname`, `url`, `sort`, `indropdown`, `last_modified`)
        VALUES
            (3, 'achievements', 'index.php?site=achievements', 1, 1, NOW())
    ");
    $snavID = (int)mysqli_insert_id($_database);
}
if ($snavID > 0) {
    safe_query("
        INSERT IGNORE INTO `navigation_website_lang`
            (`content_key`, `language`, `content`, `modulname`, `updated_at`)
        VALUES
            ('nav_sub_{$snavID}', 'de', 'Errungenschaften', 'achievements', NOW()),
            ('nav_sub_{$snavID}', 'en', 'Achievements', 'achievements', NOW()),
            ('nav_sub_{$snavID}', 'it', 'Risultati', 'achievements', NOW())
        ON DUPLICATE KEY UPDATE
            content = VALUES(content),
            modulname = VALUES(modulname),
            updated_at = VALUES(updated_at)
    ");
}

## ADMIN NAVIGATION RIGHTS ######################################################

safe_query("INSERT IGNORE INTO user_role_admin_navi_rights (id, roleID, type, modulname) VALUES
('', 1, 'link', 'achievements');");
?>
