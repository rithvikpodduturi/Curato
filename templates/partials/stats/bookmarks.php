<?php if (Curato\Helpers::is_feature_enabled('bookmarks', 'resource') && Curato\Helpers::is_addon_enabled('members')) : ?>
    <li class="c-stats__item c-stats__item--bookmarks">
        <?php echo (new Curato\Extensions\Bookmarks(get_the_ID()))->get_button('toggle_bookmark', 'c-stats__button'); ?>
    </li>
<?php endif; ?>
