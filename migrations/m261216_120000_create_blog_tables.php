<?php

use yii\db\Migration;

class m261216_120000_create_blog_tables extends Migration
{
    public function safeUp()
    {
        $tableOptions = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        // 1. Таблиця авторів (users)
        $this->createTable('{{%users}}', [
            'id' => $this->primaryKey()->unsigned(),
            'username' => $this->string(50)->notNull()->unique(),
            'email' => $this->string(100)->notNull()->unique(),
            'password_hash' => $this->string(255)->notNull(),
            'auth_key' => $this->string(32)->notNull(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        // 2. Таблиця категорій (categories)
        $this->createTable('{{%categories}}', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(100)->notNull()->unique(),
            'slug' => $this->string(100)->notNull()->unique(),
            'description' => $this->string(255)->null(),
        ], $tableOptions);

        // 3. Таблиця статей (posts)
        $this->createTable('{{%posts}}', [
            'id' => $this->primaryKey()->unsigned(),
            'title' => $this->string(150)->notNull(),
            'content' => $this->text()->notNull(),
            'image' => $this->string(255)->null(),
            'published_at' => $this->date()->notNull(),
            'category_id' => $this->integer()->unsigned()->notNull(),
            'author_id' => $this->integer()->unsigned()->notNull(),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->addForeignKey(
            'fk_posts_category',
            '{{%posts}}',
            'category_id',
            '{{%categories}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_posts_author',
            '{{%posts}}',
            'author_id',
            '{{%users}}',
            'id',
            'RESTRICT',
            'CASCADE'
        );

        // 4. Таблиця міток (tags)
        $this->createTable('{{%tags}}', [
            'id' => $this->primaryKey()->unsigned(),
            'name' => $this->string(50)->notNull()->unique(),
            'slug' => $this->string(50)->notNull()->unique(),
        ], $tableOptions);

        // 5. Проміжна таблиця зв'язку статей і міток (post_tags)
        $this->createTable('{{%post_tags}}', [
            'post_id' => $this->integer()->unsigned()->notNull(),
            'tag_id' => $this->integer()->unsigned()->notNull(),
            'PRIMARY KEY(post_id, tag_id)',
        ], $tableOptions);

        $this->addForeignKey(
            'fk_post_tags_post',
            '{{%post_tags}}',
            'post_id',
            '{{%posts}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_post_tags_tag',
            '{{%post_tags}}',
            'tag_id',
            '{{%tags}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // 6. Таблиця коментарів і відповідей (comments)
        $this->createTable('{{%comments}}', [
            'id' => $this->primaryKey()->unsigned(),
            'post_id' => $this->integer()->unsigned()->notNull(),
            'parent_id' => $this->integer()->unsigned()->null(),
            'author_name' => $this->string(50)->notNull(),
            'content' => $this->text()->notNull(),
            'is_author' => $this->tinyInteger(1)->notNull()->defaultValue(0),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->addForeignKey(
            'fk_comments_post',
            '{{%comments}}',
            'post_id',
            '{{%posts}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk_comments_parent',
            '{{%comments}}',
            'parent_id',
            '{{%comments}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // 7. Таблиця відгуків з оцінками (reviews)
        $this->createTable('{{%reviews}}', [
            'id' => $this->primaryKey()->unsigned(),
            'post_id' => $this->integer()->unsigned()->notNull(),
            'author_name' => $this->string(50)->notNull(),
            'rating' => $this->tinyInteger()->unsigned()->notNull(),
            'content' => $this->string(1000)->notNull(),
            'moderation_status' => $this->string(30)->notNull()->defaultValue('preliminary_check_passed'),
            'created_at' => $this->dateTime()->notNull()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->addForeignKey(
            'fk_reviews_post',
            '{{%reviews}}',
            'post_id',
            '{{%posts}}',
            'id',
            'CASCADE',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_reviews_post', '{{%reviews}}');
        $this->dropTable('{{%reviews}}');

        $this->dropForeignKey('fk_comments_parent', '{{%comments}}');
        $this->dropForeignKey('fk_comments_post', '{{%comments}}');
        $this->dropTable('{{%comments}}');

        $this->dropForeignKey('fk_post_tags_tag', '{{%post_tags}}');
        $this->dropForeignKey('fk_post_tags_post', '{{%post_tags}}');
        $this->dropTable('{{%post_tags}}');

        $this->dropTable('{{%tags}}');

        $this->dropForeignKey('fk_posts_author', '{{%posts}}');
        $this->dropForeignKey('fk_posts_category', '{{%posts}}');
        $this->dropTable('{{%posts}}');

        $this->dropTable('{{%categories}}');
        $this->dropTable('{{%users}}');
    }
}