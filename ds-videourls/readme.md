# Responsive Video Background Plugin

A WordPress plugin that adds responsive video backgrounds to your homepage with separate desktop and mobile video sources.

## Features

- Add video background meta fields to homepage only
- Responsive video switching (desktop/mobile)
- Automatic HTML entity decoding (fixes Vimeo URL issues)
- Shortcode and function support
- iOS compatibility with controls
- Customizable overlay and autoplay options

## Installation

1. Upload plugin folder to `/wp-content/plugins/`
2. Activate through WordPress admin
3. Meta fields will appear when editing your designated homepage

## Usage

### Admin Setup
1. Set a static page as your homepage (Settings > Reading)
2. Edit that page - you'll see "Home Page Video Background" meta box
3. Add direct video URLs (not Vimeo embed URLs)
4. Desktop video is required, mobile is optional (falls back to desktop)

### Video URLs
Use direct MP4 file URLs from Vimeo:
```
https://player.vimeo.com/external/123456.mp4?loc=external&signature=abc123
```

**Note:** Standard Vimeo embed URLs won't work. You need the direct file URLs.

### Display Methods

#### Method 1: Theme Function
```php
if (function_exists('display_responsive_video')) {
    echo display_responsive_video();
}
```

#### Method 2: Shortcode
```php
// Basic usage
[video-background]

// With content overlay
[video-background overlay="true"]
    <h1>Your content here</h1>
[/video-background]

// With options
[video-background controls="true" autoplay="false" class="custom-video"]
```

## Shortcode Parameters

- `post_id` - Specify different page (defaults to current page)
- `overlay` - Show dark overlay (true/false, default: false)
- `controls` - Show video controls (true/false, default: false) 
- `autoplay` - Auto-play video (true/false, default: true)
- `muted` - Mute video (true/false, default: true)
- `loop` - Loop video (true/false, default: true)
- `class` - Custom CSS class (default: 'video-background-container')

## CSS Classes

The plugin automatically adds these CSS classes:

- `.video-background-container` - Main container
- `.video-background-overlay` - Dark overlay (when enabled)
- `.video-background-content` - Content wrapper for shortcode

## Browser Support

- Chrome, Firefox, Safari, Edge (latest versions)
- iOS Safari (with automatic controls)
- Handles autoplay restrictions gracefully

## Troubleshooting

**Video not loading?**
- Check if URL has `&amp;` instead of `&` (plugin should fix this automatically)
- Verify the URL works when opened directly in browser
- Vimeo URLs may expire and need refreshing

**Meta box not showing?**
- Ensure you have a static page set as homepage
- Meta box only appears when editing the designated homepage

**Autoplay not working?**
- Modern browsers block autoplay in many cases
- Video will still be visible, user can click to play

## Version History

- 2.0 - Complete rewrite with shortcode support and better error handling
- 1.1 - Added mobile/desktop responsive switching
- 1.0 - Basic video URL meta boxes

## Requirements

- WordPress 5.0+
- PHP 7.4+