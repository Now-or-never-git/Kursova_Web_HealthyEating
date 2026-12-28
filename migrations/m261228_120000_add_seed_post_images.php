<?php

use yii\db\Migration;

/**
 * Записує фото п'яти початкових статей. Самі файли лежать у web/uploads/
 */
class m261228_120000_add_seed_post_images extends Migration
{
    private const IMAGES = [
        1 => 'uploads/post_35ce9ab8beebf4ec.jpg',
        2 => 'uploads/post_12094387cea791a6.jpg',
        3 => 'uploads/post_c75d2ad1626aee29.jpg',
        4 => 'uploads/post_6364eb0db068288f.jpg',
        5 => 'uploads/post_8ecd874b0d479039.jpg',
    ];

    public function safeUp()
    {
        foreach (self::IMAGES as $id => $image) {
            $this->update('{{%posts}}', ['image' => $image], ['id' => $id, 'image' => null]);
        }
    }

    public function safeDown()
    {
        foreach (self::IMAGES as $id => $image) {
            $this->update('{{%posts}}', ['image' => null], ['id' => $id, 'image' => $image]);
        }
    }
}
