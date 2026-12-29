-- Migration 016: Clear image names (title) for gallery items in cms_content
-- Gallery images no longer prompt for or display image names.

UPDATE `cms_content`
SET `title` = NULL
WHERE `page_slug` = 'gallery_item';
