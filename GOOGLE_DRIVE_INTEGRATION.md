# Google Drive Video Integration Implementation

## Overview
This document describes the complete Google Drive video storage system implemented in CricLearn, enabling admins to upload videos to Google Drive and embed them directly on the website with custom thumbnails.

## Implementation Details

### 1. Database Schema Updates
**File Modified**: `config/db.php`

Added two new columns to the `videos` table:
- `google_drive_id` (VARCHAR 255): Stores the Google Drive file ID
- `thumbnail_url` (VARCHAR 255): Stores the custom thumbnail URL (local or external)

The schema includes automatic migration logic that adds these columns if they don't already exist.

### 2. Helper Functions
**File Modified**: `includes/functions.php`

Added new function:
```php
function get_google_drive_embed_url($google_drive_id): string
```

Converts a Google Drive file ID to an embeddable preview URL:
```
https://drive.google.com/file/d/{FILE_ID}/preview
```

Existing function `get_youtube_embed_url()` remains unchanged for backward compatibility.

### 3. Admin Video Management
**File Modified**: `admin/manage_videos.php`

Enhanced admin interface to support both YouTube and Google Drive videos:

**Features**:
- Video source selector (YouTube / Google Drive)
- Dynamic form fields that show/hide based on selection
- YouTube URL input field (required for YouTube videos)
- Google Drive ID input field (required for Google Drive videos)
- Custom thumbnail file upload (optional)
- Thumbnail URL fallback option
- Automatic thumbnail upload directory creation
- Thumbnail preview display in existing videos table

**Supported Thumbnail Formats**: JPG, JPEG, PNG, WebP, GIF

**Recommended Thumbnail Size**: 320x180px or 640x360px

**Upload Directory**: `/assets/img/thumbnails/`

**Instructions for Google Drive File IDs**:
1. Upload video to Google Drive
2. Share the file (set to "Anyone with the link can view")
3. Right-click → Share → Copy the link
4. Extract ID from: `https://drive.google.com/file/d/THIS_IS_YOUR_ID/view?usp=sharing`
5. Paste the ID in the form

### 4. Student Video Display
**Files Modified**:
- `student/batting.php`
- `student/bowling.php`
- `student/fielding.php`

**Updates**:
- Dynamic embed URL detection (checks for Google Drive ID first, then YouTube URL)
- Custom thumbnail display with fallback to SVG placeholder
- Interactive play button overlay on thumbnails
- Click-to-play functionality that embeds video below thumbnail
- Auto-mark as watched after 5 seconds of playback
- Maintains existing bookmark and "Mark as Watched" functionality

**Placeholder Thumbnail**: Generates default teal-colored SVG with play icon if no custom thumbnail provided

### 5. Thumbnail Directory
**Created**: `/assets/img/thumbnails/`

This directory stores all custom thumbnails uploaded by admins. Files are named with timestamp prefix to prevent conflicts:
```
{UNIX_TIMESTAMP}_{ORIGINAL_FILENAME}
```

## Backward Compatibility

✅ All existing YouTube videos continue to work without modification
✅ YouTube videos can be managed through the updated admin interface
✅ No database migration required (uses ALTER TABLE with EXISTS checks)
✅ Existing video progress tracking remains unchanged
✅ All student video features (bookmarks, watched status) work with both sources

## How to Use

### For Admins

1. **Adding a Google Drive Video**:
   - Go to Admin Dashboard → Manage Videos
   - Fill in the video details
   - Select "Google Drive" as video source
   - Paste the Google Drive file ID
   - (Optional) Upload a custom thumbnail or paste thumbnail URL
   - Click "Add Video"

2. **Editing a Google Drive Video**:
   - Edit the existing video in the table
   - Update any fields as needed
   - Upload a new thumbnail if desired
   - Click "Edit"

3. **Getting the Google Drive File ID**:
   - Share your video file in Google Drive
   - Copy the share link
   - The ID is the long string between `/d/` and `/view`

### For Students

1. **Watching Videos**:
   - Navigate to Batting, Bowling, or Fielding sections
   - Videos display with thumbnail preview
   - Click the play button to watch
   - Video auto-marks as watched after 5 seconds
   - Can manually mark as watched if preferred
   - Click bookmark icon to save videos for later

2. **Video Thumbnails**:
   - Custom thumbnails display if admin uploaded one
   - Default placeholder appears if no custom thumbnail
   - Thumbnails attract students' attention and improve UX

## Security Considerations

✅ Google Drive file IDs are validated (must not be empty)
✅ Thumbnail file uploads validated by extension (JPG, PNG, JPEG, WebP, GIF)
✅ Files stored outside web root recommendations (in assets folder)
✅ Filenames sanitized to prevent directory traversal
✅ All admin functions require `admin_auth_check.php`
✅ All student functions require `auth_check.php`

## Technical Specifications

### Google Drive Embed URL Format
```
https://drive.google.com/file/d/{FILE_ID}/preview
```

This URL serves a preview/preview mode that allows viewing without downloading.

### Thumbnail Upload Specifications
- **Max file size**: Controlled by PHP `upload_max_filesize` (default 2MB)
- **Allowed types**: Image files (jpg, jpeg, png, webp, gif)
- **Storage**: Local filesystem at `/assets/img/thumbnails/`
- **Access**: Via HTTP GET requests

### Database Columns
```sql
google_drive_id     VARCHAR(255) DEFAULT NULL
thumbnail_url       VARCHAR(255) DEFAULT NULL
```

## Troubleshooting

### Videos Not Displaying
1. Verify Google Drive file is shared ("Anyone with the link can view")
2. Confirm the file ID is correct
3. Check that the file is actually a video supported by Google Drive preview
4. Test the Google Drive URL directly in browser

### Thumbnails Not Showing
1. Verify thumbnail file upload succeeded (check admin table)
2. Confirm file format is supported (JPG, PNG, JPEG, WebP, GIF)
3. Check file permissions on `/assets/img/thumbnails/` directory
4. Clear browser cache if using fallback URL

### Admin Can't Add Videos
1. Verify admin user is logged in
2. Check that `/assets/img/thumbnails/` directory exists and is writable
3. Review PHP error logs for upload errors
4. Ensure form enctype is `multipart/form-data`

## Future Enhancements

Possible future improvements:
- YouTube thumbnail scraping for auto-generated previews
- Video upload statistics and view tracking
- Bulk video import/export
- Thumbnail cropping tool
- Video duration display
- Multi-language support for admin UI
- Video transcoding/format conversion
- Automatic subtitle generation

## Files Changed Summary

| File | Change Type | Purpose |
|------|------------|---------|
| `config/db.php` | Modified | Schema migration for Google Drive support |
| `includes/functions.php` | Modified | Added `get_google_drive_embed_url()` function |
| `admin/manage_videos.php` | Modified | Enhanced admin UI for dual video sources |
| `student/batting.php` | Modified | Updated video display with thumbnails |
| `student/bowling.php` | Modified | Updated video display with thumbnails |
| `student/fielding.php` | Modified | Updated video display with thumbnails |
| `assets/img/thumbnails/` | Created | Thumbnail storage directory |

## Support

For issues or questions about the Google Drive integration:
1. Verify Google Drive share settings
2. Check admin panel error messages
3. Review browser console for JavaScript errors
4. Test with sample Google Drive video first
5. Review this documentation for troubleshooting

---

**Version**: 1.0  
**Date Implemented**: 2024  
**Status**: Complete and Ready for Use
