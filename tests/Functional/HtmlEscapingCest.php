<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\models\Comment;
use app\models\Review;
use app\tests\Fixtures\PostFixture;
use app\tests\Support\FunctionalTester;

final class HtmlEscapingCest
{
    private const NAME = '<b>Хакер</b>';
    private const TEXT = '<script>alert("xss")</script> Білки & жири';

    private const ESCAPED_NAME = '&lt;b&gt;Хакер&lt;/b&gt;';
    private const ESCAPED_TEXT = '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt; Білки &amp; жири';

    public function _fixtures(): array
    {
        return [
            'posts' => PostFixture::class,
        ];
    }

    public function reviewIsShownAsPlainText(FunctionalTester $I): void
    {
        $I->haveRecord(Review::class, [
            'post_id' => 1,
            'author_name' => self::NAME,
            'rating' => 5,
            'content' => self::TEXT,
            'moderation_status' => Review::STATUS_APPROVED,
        ]);

        $I->amOnRoute('site/view', ['id' => 1]);

        $this->seeEscaped($I);
    }

    public function commentIsShownAsPlainText(FunctionalTester $I): void
    {
        $I->haveRecord(Comment::class, [
            'post_id' => 1,
            'author_name' => self::NAME,
            'content' => self::TEXT,
        ]);

        $I->amOnRoute('site/view', ['id' => 1]);

        $this->seeEscaped($I);
    }

    private function seeEscaped(FunctionalTester $I): void
    {
        $I->seeResponseCodeIs(200);
        $I->seeInSource(self::ESCAPED_NAME);
        $I->seeInSource(self::ESCAPED_TEXT);
        $I->dontSeeInSource(self::NAME);
        $I->dontSeeInSource('<script>alert');
    }
}
