<?php

use yii\db\Migration;

final class m261231_200000_merge_catalog_dvds_into_lehrbuecher extends Migration
{
    public function up(): void
    {
        // Medium-Information erhalten: DVDs ohne explizites DVD-Tag entsprechend markieren
        $this->execute(<<<'SQL'
UPDATE `catalog`
SET `tags` = CASE
    WHEN `tags` IS NULL OR TRIM(`tags`) = '' THEN 'DVD,Lehrvideo'
    WHEN LOWER(`tags`) LIKE '%dvd%' THEN `tags`
    ELSE CONCAT(`tags`, ',DVD')
END
WHERE `category` = 'dvds'
SQL);

        // Kategorie und URLs zusammenführen
        $this->update('catalog', ['category' => 'lehrbuecher'], ['category' => 'dvds']);
        $this->execute("UPDATE `catalog` SET `url` = REPLACE(`url`, '/katalog/dvds/', '/katalog/lehrbuecher/') WHERE `url` LIKE '/katalog/dvds/%'");

        // ENUM bereinigen
        $this->alterColumn('catalog', 'category', "ENUM('lehrbuecher','buecher') NULL");

        $this->updateSearchView();
    }

    public function down(): void
    {
        // ENUM wieder erweitern
        $this->alterColumn('catalog', 'category', "ENUM('lehrbuecher','buecher','dvds') NULL");

        // Best-Effort: ehemalige DVDs anhand des DVD-Tags zurückführen
        $this->execute("UPDATE `catalog` SET `category` = 'dvds', `url` = REPLACE(`url`, '/katalog/lehrbuecher/', '/katalog/dvds/') WHERE `category` = 'lehrbuecher' AND (LOWER(`tags`) LIKE '%dvd%' OR LOWER(`tags`) LIKE '%lehrvideo%')");

        $this->execute(<<<'SQL'
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `search` AS
select 'advertisement' AS `tableName`,`a`.`id` AS `tableId`,'advertisement' AS `context`,`a`.`id` AS `id`,'' AS `contextKey`,`a`.`title` AS `title`,concat('Kategorie: ',`c`.`name`,', Region: ',`a`.`region`,' (',`a`.`country`,')') AS `subtitle`,'' AS `abstract`,`a`.`longtext` AS `content`,'' AS `keywords`,`a`.`url` AS `url`,`a`.`category_id` AS `category`,'0' AS `ratingAvg`,'0' AS `ratings`,'0' AS `comments`,`a`.`date` AS `created`,`a`.`date` AS `modified`
from (`advertisement` `a` join `advertisement_category` `c` on(`c`.`id` = `a`.`category_id`))
where `a`.`hidden` = 0 and `a`.`deleted` = 0 and `a`.`date` > NOW() - INTERVAL 60 DAY

union all
select 'blog' AS `tableName`,`blog`.`id` AS `tableId`,'blog' AS `context`,`blog`.`id` AS `id`,'' AS `contextKey`,`blog`.`title` AS `title`,`blog`.`subtitle` AS `subtitle`,`blog`.`abstract` AS `abstract`,`blog`.`text` AS `content`,'' AS `keywords`,`blog`.`url` AS `url`,`blog`.`categoryId` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`blog`.`created` AS `created`,`blog`.`modified` AS `modified`
from `blog` left join `content_stat` `cs` on (`cs`.`content_type`='blog' and `cs`.`content_id`=`blog`.`id`)
where `blog`.`deleted` is null and `blog`.`movedTo` is null

union all
select 'catalog' AS `tableName`,`catalog`.`id` AS `tableId`,replace(replace(replace(`catalog`.`category`,'lehrbuecher','lehrbuch'),'buecher','buch'),'dvds','dvd') AS `context`,`catalog`.`id` AS `id`,'' AS `contextKey`,`catalog`.`title` AS `title`,`catalog`.`subtitle` AS `subtitle`,`catalog`.`abstract` AS `abstract`,`catalog`.`text` AS `content`,concat_ws(' ',coalesce(`catalog`.`autor`,''),coalesce(`catalog`.`series`,''),coalesce(`catalog`.`publisher`,''),coalesce(`catalog`.`blurb`,''),coalesce(`catalog`.`asin`,''),coalesce(`catalog`.`isbn`,''),coalesce(`catalog`.`ean`,'')) AS `keywords`,`catalog`.`url` AS `url`,`catalog`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`catalog`.`created` AS `created`,`catalog`.`modified` AS `modified`
from `catalog` left join `content_stat` `cs` on (`cs`.`content_type`='catalog' and `cs`.`content_id`=`catalog`.`id`)
where `catalog`.`deleted` = 0

union all
select 'fingering' AS `tableName`,`fingering`.`id` AS `tableId`,'fingering' AS `context`,`fingering`.`id` AS `id`,'' AS `contextKey`,`fingering`.`title` AS `title`,'' AS `subtitle`,`fingering`.`abstract` AS `abstract`,'' AS `content`,'' AS `keywords`,`fingering`.`url` AS `url`,`fingering`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`fingering`.`created` AS `created`,`fingering`.`modified` AS `modified`
from `fingering` left join `content_stat` `cs` on (`cs`.`content_type`='fingering' and `cs`.`content_id`=`fingering`.`id`)
where `fingering`.`deleted` = 0

union all
select 'lesson' AS `tableName`,`lesson`.`id` AS `tableId`,'lesson' AS `context`,`lesson`.`id` AS `id`,'' AS `contextKey`,`lesson`.`title` AS `title`,'' AS `subtitle`,`lesson`.`abstract` AS `abstract`,`lesson`.`text` AS `content`,'' AS `keywords`,`lesson`.`url` AS `url`,`lesson`.`path` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`lesson`.`created` AS `created`,`lesson`.`modified` AS `modified`
from `lesson` left join `content_stat` `cs` on (`cs`.`content_type`='lesson' and `cs`.`content_id`=`lesson`.`id`)
where `lesson`.`deleted` = 0

union all
select 'glossar' AS `tableName`,`glossar`.`id` AS `tableId`,'glossar' AS `context`,`glossar`.`id` AS `id`,'' AS `contextKey`,`glossar`.`title` AS `title`,'' AS `subtitle`,`glossar`.`abstract` AS `abstract`,`glossar`.`content` AS `content`,'' AS `keywords`,`glossar`.`url` AS `url`,`glossar`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`glossar`.`created` AS `created`,`glossar`.`modified` AS `modified`
from `glossar` left join `content_stat` `cs` on (`cs`.`content_type`='glossar' and `cs`.`content_id`=`glossar`.`id`)
where `glossar`.`deleted` = 0 and `glossar`.`hidden` = 0

union all
select 'album' AS `tableName`,`album`.`id` AS `tableId`,'album' AS `context`,`album`.`id` AS `id`,'' AS `contextKey`,`album`.`title` AS `title`,`album`.`subtitle` AS `subtitle`,`album`.`abstract` AS `abstract`,`album`.`text` AS `content`,concat_ws(' ',coalesce(`album`.`artist`,''),coalesce(`album`.`text`,''),coalesce(`album`.`tracklist`,''),coalesce(`album`.`label`,''),coalesce(`album`.`copyright`,''),coalesce(`album`.`genres`,''),coalesce(`album`.`asin`,''),coalesce(`album`.`bandcamp`,'')) AS `keywords`,`album`.`url` AS `url`,'' AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`album`.`created` AS `created`,`album`.`modified` AS `modified`
from `album` left join `content_stat` `cs` on (`cs`.`content_type`='album' and `cs`.`content_id`=`album`.`id`)
where `album`.`deleted` = 0

union all
select 'video' AS `tableName`,`video`.`id` AS `tableId`,'video' AS `context`,`video`.`id` AS `id`,concat(`video`.`platform`,':',`video`.`key`) AS `contextKey`,`video`.`title` AS `title`,'' AS `subtitle`,`video`.`abstract` AS `abstract`,`video`.`text` AS `content`,'' AS `keywords`,`video`.`url` AS `url`,NULL AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`video`.`created` AS `created`,`video`.`modified` AS `modified`
from `video` left join `content_stat` `cs` on (`cs`.`content_type`='video' and `cs`.`content_id`=`video`.`id`)
where `video`.`deleted` is null
SQL);
    }

    private function updateSearchView(): void
    {
        $this->execute(<<<'SQL'
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `search` AS
select 'advertisement' AS `tableName`,`a`.`id` AS `tableId`,'advertisement' AS `context`,`a`.`id` AS `id`,'' AS `contextKey`,`a`.`title` AS `title`,concat('Kategorie: ',`c`.`name`,', Region: ',`a`.`region`,' (',`a`.`country`,')') AS `subtitle`,'' AS `abstract`,`a`.`longtext` AS `content`,'' AS `keywords`,`a`.`url` AS `url`,`a`.`category_id` AS `category`,'0' AS `ratingAvg`,'0' AS `ratings`,'0' AS `comments`,`a`.`date` AS `created`,`a`.`date` AS `modified`
from (`advertisement` `a` join `advertisement_category` `c` on(`c`.`id` = `a`.`category_id`))
where `a`.`hidden` = 0 and `a`.`deleted` = 0 and `a`.`date` > NOW() - INTERVAL 60 DAY

union all
select 'blog' AS `tableName`,`blog`.`id` AS `tableId`,'blog' AS `context`,`blog`.`id` AS `id`,'' AS `contextKey`,`blog`.`title` AS `title`,`blog`.`subtitle` AS `subtitle`,`blog`.`abstract` AS `abstract`,`blog`.`text` AS `content`,'' AS `keywords`,`blog`.`url` AS `url`,`blog`.`categoryId` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`blog`.`created` AS `created`,`blog`.`modified` AS `modified`
from `blog` left join `content_stat` `cs` on (`cs`.`content_type`='blog' and `cs`.`content_id`=`blog`.`id`)
where `blog`.`deleted` is null and `blog`.`movedTo` is null

union all
select 'catalog' AS `tableName`,`catalog`.`id` AS `tableId`,replace(replace(`catalog`.`category`,'lehrbuecher','lehrbuch'),'buecher','buch') AS `context`,`catalog`.`id` AS `id`,'' AS `contextKey`,`catalog`.`title` AS `title`,`catalog`.`subtitle` AS `subtitle`,`catalog`.`abstract` AS `abstract`,`catalog`.`text` AS `content`,concat_ws(' ',coalesce(`catalog`.`autor`,''),coalesce(`catalog`.`series`,''),coalesce(`catalog`.`publisher`,''),coalesce(`catalog`.`blurb`,''),coalesce(`catalog`.`asin`,''),coalesce(`catalog`.`isbn`,''),coalesce(`catalog`.`ean`,'')) AS `keywords`,`catalog`.`url` AS `url`,`catalog`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`catalog`.`created` AS `created`,`catalog`.`modified` AS `modified`
from `catalog` left join `content_stat` `cs` on (`cs`.`content_type`='catalog' and `cs`.`content_id`=`catalog`.`id`)
where `catalog`.`deleted` = 0

union all
select 'fingering' AS `tableName`,`fingering`.`id` AS `tableId`,'fingering' AS `context`,`fingering`.`id` AS `id`,'' AS `contextKey`,`fingering`.`title` AS `title`,'' AS `subtitle`,`fingering`.`abstract` AS `abstract`,'' AS `content`,'' AS `keywords`,`fingering`.`url` AS `url`,`fingering`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`fingering`.`created` AS `created`,`fingering`.`modified` AS `modified`
from `fingering` left join `content_stat` `cs` on (`cs`.`content_type`='fingering' and `cs`.`content_id`=`fingering`.`id`)
where `fingering`.`deleted` = 0

union all
select 'lesson' AS `tableName`,`lesson`.`id` AS `tableId`,'lesson' AS `context`,`lesson`.`id` AS `id`,'' AS `contextKey`,`lesson`.`title` AS `title`,'' AS `subtitle`,`lesson`.`abstract` AS `abstract`,`lesson`.`text` AS `content`,'' AS `keywords`,`lesson`.`url` AS `url`,`lesson`.`path` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`lesson`.`created` AS `created`,`lesson`.`modified` AS `modified`
from `lesson` left join `content_stat` `cs` on (`cs`.`content_type`='lesson' and `cs`.`content_id`=`lesson`.`id`)
where `lesson`.`deleted` = 0

union all
select 'glossar' AS `tableName`,`glossar`.`id` AS `tableId`,'glossar' AS `context`,`glossar`.`id` AS `id`,'' AS `contextKey`,`glossar`.`title` AS `title`,'' AS `subtitle`,`glossar`.`abstract` AS `abstract`,`glossar`.`content` AS `content`,'' AS `keywords`,`glossar`.`url` AS `url`,`glossar`.`category` AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`glossar`.`created` AS `created`,`glossar`.`modified` AS `modified`
from `glossar` left join `content_stat` `cs` on (`cs`.`content_type`='glossar' and `cs`.`content_id`=`glossar`.`id`)
where `glossar`.`deleted` = 0 and `glossar`.`hidden` = 0

union all
select 'album' AS `tableName`,`album`.`id` AS `tableId`,'album' AS `context`,`album`.`id` AS `id`,'' AS `contextKey`,`album`.`title` AS `title`,`album`.`subtitle` AS `subtitle`,`album`.`abstract` AS `abstract`,`album`.`text` AS `content`,concat_ws(' ',coalesce(`album`.`artist`,''),coalesce(`album`.`text`,''),coalesce(`album`.`tracklist`,''),coalesce(`album`.`label`,''),coalesce(`album`.`copyright`,''),coalesce(`album`.`genres`,''),coalesce(`album`.`asin`,''),coalesce(`album`.`bandcamp`,'')) AS `keywords`,`album`.`url` AS `url`,'' AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`album`.`created` AS `created`,`album`.`modified` AS `modified`
from `album` left join `content_stat` `cs` on (`cs`.`content_type`='album' and `cs`.`content_id`=`album`.`id`)
where `album`.`deleted` = 0

union all
select 'video' AS `tableName`,`video`.`id` AS `tableId`,'video' AS `context`,`video`.`id` AS `id`,concat(`video`.`platform`,':',`video`.`key`) AS `contextKey`,`video`.`title` AS `title`,'' AS `subtitle`,`video`.`abstract` AS `abstract`,`video`.`text` AS `content`,'' AS `keywords`,`video`.`url` AS `url`,NULL AS `category`,COALESCE(`cs`.`rating_avg`,0) AS `ratingAvg`,COALESCE(`cs`.`rating_count`,0) AS `ratings`,COALESCE(`cs`.`comment_count`,0) AS `comments`,`video`.`created` AS `created`,`video`.`modified` AS `modified`
from `video` left join `content_stat` `cs` on (`cs`.`content_type`='video' and `cs`.`content_id`=`video`.`id`)
where `video`.`deleted` is null
SQL);
    }
}
