<?php

use yii\db\Migration;

final class m261228_120000_add_query_indexes extends Migration
{
    public function up(): void
    {
        // advertisement: aktive Listen/Feed/Reminder/Category-Count
        $this->createIndex('idx_ad_active_date', 'advertisement', ['deleted', 'hidden', 'date']);
        $this->createIndex('idx_ad_active_category_date', 'advertisement', ['deleted', 'hidden', 'category_id', 'date']);
        $this->createIndex('idx_ad_reminder', 'advertisement', ['deleted', 'hidden', 'reminded', 'date']);
        $this->createIndex('idx_ad_email_status', 'advertisement', ['email', 'deleted', 'hidden', 'id']);

        // comment: Widget/Detailseite (tableName+tableId+active+deleted ORDER BY created DESC)
        $this->createIndex('idx_comment_target_active_created', 'comment', ['tableName', 'tableId', 'active', 'deleted', 'created']);

        // rating: Self-Join/Latest + GROUP BY tableName,tableId
        $this->createIndex('idx_rating_target_id', 'rating', ['tableName', 'tableId', 'id']);
        $this->createIndex('idx_rating_created', 'rating', ['created']);

        // blog: sichtbare Einträge nach modified
        $this->createIndex('idx_blog_visible_modified', 'blog', ['deleted', 'movedTo', 'modified']);

        // catalog: Kategorie-Listen + URL-Lookup
        $this->createIndex('idx_catalog_category_deleted_modified', 'catalog', ['category', 'deleted', 'modified']);
        $this->createIndex('idx_catalog_url_category_deleted', 'catalog', ['url', 'category', 'deleted']);

        // video: eid-Lookup + sichtbare Einträge nach modified
        $this->createIndex('idx_video_eid', 'video', ['eid']);
        $this->createIndex('idx_video_deleted_modified', 'video', ['deleted', 'modified']);

        // album: sichtbare Einträge nach modified
        $this->createIndex('idx_album_deleted_modified', 'album', ['deleted', 'modified']);

        // glossar: sichtbare Einträge/Kategorie nach autosort
        $this->createIndex('idx_glossar_visible_category_autosort', 'glossar', ['deleted', 'hidden', 'category', 'autosort']);
        $this->createIndex('idx_glossar_visible_autosort', 'glossar', ['deleted', 'hidden', 'autosort']);

        // lesson: sichtbare Einträge nach modified/autosort
        $this->createIndex('idx_lesson_deleted_modified', 'lesson', ['deleted', 'modified']);
        $this->createIndex('idx_lesson_deleted_autosort', 'lesson', ['deleted', 'autosort']);

        // fingering: Kategorie-Listing
        $this->createIndex('idx_fingering_category_deleted', 'fingering', ['category', 'deleted']);

        // searchlog: Term-Lookup (addTerm)
        $this->createIndex('idx_searchlog_term', 'searchlog', ['term']);
    }

    public function down(): void
    {
        $this->dropIndex('idx_searchlog_term', 'searchlog');

        $this->dropIndex('idx_fingering_category_deleted', 'fingering');

        $this->dropIndex('idx_lesson_deleted_autosort', 'lesson');
        $this->dropIndex('idx_lesson_deleted_modified', 'lesson');

        $this->dropIndex('idx_glossar_visible_autosort', 'glossar');
        $this->dropIndex('idx_glossar_visible_category_autosort', 'glossar');

        $this->dropIndex('idx_album_deleted_modified', 'album');

        $this->dropIndex('idx_video_deleted_modified', 'video');
        $this->dropIndex('idx_video_eid', 'video');

        $this->dropIndex('idx_catalog_url_category_deleted', 'catalog');
        $this->dropIndex('idx_catalog_category_deleted_modified', 'catalog');

        $this->dropIndex('idx_blog_visible_modified', 'blog');

        $this->dropIndex('idx_rating_created', 'rating');
        $this->dropIndex('idx_rating_target_id', 'rating');

        $this->dropIndex('idx_comment_target_active_created', 'comment');

        $this->dropIndex('idx_ad_email_status', 'advertisement');
        $this->dropIndex('idx_ad_reminder', 'advertisement');
        $this->dropIndex('idx_ad_active_category_date', 'advertisement');
        $this->dropIndex('idx_ad_active_date', 'advertisement');
    }
}
