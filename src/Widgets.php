<?php

declare(strict_types=1);

namespace Dotclear\Plugin\lastBlogUpdate;

use Dotclear\App;
use Dotclear\Database\Statement\SelectStatement;
use Dotclear\Helper\Date;
use Dotclear\Helper\Html\Html;
use Dotclear\Plugin\widgets\WidgetsStack;
use Dotclear\Plugin\widgets\WidgetsElement;

/**
 * @brief   lastBlogUpdate widgets class.
 * @ingroup lastBlogUpdate
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Widgets
{
    public static function initWidgets(WidgetsStack $w): void
    {
        $w
            ->create(
                'lastblogupdate',
                __('Last blog update'),
                self::parseWidget(...),
                null,
                'Show the dates of last updates of your blog in a widget'
            )
            ->addTitle(__('Dates of lastest updates'))
            ->setting(
                'blog_show',
                __('Show blog update'),
                1,
                'check'
            )
            ->setting(
                'blog_title',
                __('Title for blog update:'),
                __('Blog:'),
                'text'
            )
            ->setting(
                'blog_text',
                __('Text for blog update:'),
                __('%Y-%m-%d %H:%M'),
                'text'
            )
            ->setting(
                'post_show',
                __('Show entry update'),
                1,
                'check'
            )
            ->setting(
                'post_title',
                __('Title for entries update:'),
                __('Entries:'),
                'text'
            )
            ->setting(
                'post_text',
                __('Text for entries update:'),
                __('%Y-%m-%d %H:%M'),
                'text'
            )
            ->setting(
                'comment_show',
                __('Show comment update'),
                1,
                'check'
            )
            ->setting(
                'comment_title',
                __('Title for comments update:'),
                __('Comments:'),
                'text'
            )
            ->setting(
                'comment_text',
                __('Text for comments update:'),
                __('%Y-%m-%d %H:%M'),
                'text'
            )
            ->setting(
                'media_show',
                __('Show media update'),
                1,
                'check'
            )
            ->setting(
                'media_title',
                __('Title for media update:'),
                __('Medias:'),
                'text'
            )
            ->setting(
                'media_text',
                __('Text for media update:'),
                __('%Y-%m-%d %H:%M'),
                'text'
            );

        # --BEHAVIOR-- lastBlogUpdateWidgetInit - WidgetsElement
        App::behavior()->callBehavior('lastBlogUpdateWidgetInit', $w);

        $_ = $w->get('lastblogupdate');
        if (!($_ instanceof WidgetsElement)) {
            return;
        }
        $_
            ->addHomeOnly()
            ->addContentOnly()
            ->addClass()
            ->addOffline();
    }

    public static function parseWidget(WidgetsElement $w): string
    {
        if ($w->get('offline') || !App::blog()->isDefined()) {
            return '';
        }

        # Nothing to display
        if (!$w->checkHomeOnly(App::url()->getType())
        || !$w->get('blog_show') && !$w->get('post_show') && !$w->get('comment_show') && !$w->get('media_show')
        || !$w->get('blog_text') && !$w->get('post_text') && !$w->get('comment_text') && !$w->get('media_text')) {
            return '';
        }
        $blog = '';
        $post = '';
        $comment = '';
        $media = '';
        $addons = '';
        $tz   = is_string(App::blog()->settings()->get('system')->get('blog_timezone')) ? App::blog()->settings()->get('system')->get('blog_timezone') : 'UTC';

        # Blog
        if ($w->get('blog_show') && $w->get('blog_text')) {
            $title = is_string($w->get('blog_title')) && !empty($w->get('blog_title')) ? sprintf('<strong>%s</strong>', Html::escapeHTML($w->get('blog_title'))) : '';
            $text  = is_string($w->get('blog_text')) ? Date::str($w->get('blog_text'), App::blog()->upddt(), $tz) : '';
            $blog  = sprintf('<li>%s %s</li>', $title, $text);
        }

        # Post
        if ($w->get('post_show') && $w->get('post_text')) {
            $rs = App::blog()->getPosts(['order' => 'post_upddt DESC', 'limit' => 1, 'no_content' => true]);
            if (!$rs->isEmpty()) {
                $title = is_string($w->get('post_title')) && !empty($w->get('post_title')) ? sprintf('<strong>%s</strong>', Html::escapeHTML($w->get('post_title'))) : '';
                $text  = is_string($w->get('post_text')) ? Date::str($w->get('post_text'), strtotime($rs->strField('post_upddt')), $tz) : '';
                $link  = $rs->getURL();
                $over  = $rs->strField('post_title');

                $post = sprintf('<li>%s <a href="%s" title="%s">%s</a></li>', $title, Html::escapeURL($link), Html::escapeHTML($over), Html::escapeHTML($text));
            }
        }

        # Comment
        if ($w->get('comment_show') && $w->get('comment_text')) {
            $rs = App::blog()->getComments(['order' => 'comment_upddt DESC', 'limit' => 1, 'no_content' => true]);
            if (!$rs->isEmpty()) {
                $title = is_string($w->get('comment_title')) && !empty($w->get('comment_title')) ? sprintf('<strong>%s</strong>', Html::escapeHTML($w->get('comment_title'))) : '';
                $text  = is_string($w->get('comment_text')) ? Date::str($w->get('comment_text'), (int) strtotime($rs->strField('comment_upddt')), $tz) : '';
                $link  = App::blog()->url() . App::postTypes()->get($rs->strField('post_type'))->publicUrl(Html::sanitizeURL($rs->strField('post_url'))) . '#c' . $rs->intField('comment_id');
                $over  = $rs->strField('post_title');

                $comment = sprintf('<li>%s <a href="%s" title="%s">%s</a></li>', $title, Html::escapeURL($link), Html::escapeHTML($over), Html::escapeHTML($text));
            }
        }

        # Media
        if ($w->get('media_show') && $w->get('media_text')) {
            $path = App::blog()->settings()->get('system')->get('public_path');
            $sql  = new SelectStatement();
            $rs   = $sql->from(App::db()->con()->prefix() . App::postMedia()::MEDIA_TABLE_NAME)
                ->column('media_upddt')
                ->where('media_path = ' . $sql->quote(is_string($path) ? $path : ''))
                ->order('media_upddt DESC')
                ->limit(1)
                ->select();

            if (!is_null($rs) && !$rs->isEmpty()) {
                $title = is_string($w->get('media_title')) && !empty($w->get('media_title')) ? sprintf('<strong>%s</strong>', Html::escapeHTML($w->get('media_title'))) : '';
                $text  = is_string($w->get('media_text')) ? Date::str($w->get('media_text'), (int) strtotime($rs->strField('media_upddt')), $tz) : '';

                $media = sprintf('<li>%s %s</li>', $title, $text);
            }
        }

        # --BEHAVIOR-- lastBlogUpdateWidgetParse
        $addons = App::behavior()->callBehavior('lastBlogUpdateWidgetParse', $w);

        # Nothing to display
        if (!$blog && !$post && !$comment && !$media && !$addons) {
            return '';
        }

        # Display
        return $w->renderDiv(
            (bool) $w->get('content_only'),
            'lastblogupdate' . (is_string($w->get('class')) ? ' ' . $w->get('class') : ''),
            '',
            (is_string($w->get('title')) && !empty($w->get('title')) ? $w->renderTitle(Html::escapeHTML($w->get('title'))) : '') .
                sprintf('<ul>%s</ul>', $blog . $post . $comment . $media . $addons)
        );
    }
}
