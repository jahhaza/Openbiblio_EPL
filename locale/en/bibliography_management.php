<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management & Recommendation Management */

# Navigation
$trans["genreNav"] = "\$text = 'Genre Management';";
$trans["genreNewNav"] = "\$text = 'Add New Genre';";
$trans["genreEditNav"] = "\$text = 'Edit Genre';";
$trans["genreBooksNav"] = "\$text = 'Books in Genre';";
$trans["recNav"] = "\$text = 'Recommendations';";
$trans["recNewNav"] = "\$text = 'Add Recommendation';";
$trans["recEditNav"] = "\$text = 'Edit Recommendation';";
$trans["opacRecNav"] = "\$text = 'Recommended & Genres';";

# Genre Management - List & Common
$trans["genreTitle"] = "\$text = 'Genre Management';";
$trans["genreAddNew"] = "\$text = 'Add New Genre';";
$trans["genreFilterAll"] = "\$text = 'All';";
$trans["genreStatus_Y"] = "\$text = 'Active';";
$trans["genreStatus_N"] = "\$text = 'Inactive';";
$trans["genreColFunction"] = "\$text = 'Function';";
$trans["genreColName"] = "\$text = 'Genre Name';";
$trans["genreColCode"] = "\$text = 'Code / Slug';";
$trans["genreColDescription"] = "\$text = 'Description';";
$trans["genreColSort"] = "\$text = 'Sort Order';";
$trans["genreColBooks"] = "\$text = 'Bibliographies';";
$trans["genreColStatus"] = "\$text = 'Status';";
$trans["genreEdit"] = "\$text = 'edit';";
$trans["genreDelete"] = "\$text = 'del';";
$trans["genreViewBooks"] = "\$text = 'view books';";
$trans["genreNone"] = "\$text = 'No genres found.';";

# Genre Management - Form
$trans["genreNewTitle"] = "\$text = 'Add New Genre';";
$trans["genreEditTitle"] = "\$text = 'Edit Genre: %name%';";
$trans["genreFieldName"] = "\$text = 'Genre Name';";
$trans["genreFieldCode"] = "\$text = 'Code / Slug';";
$trans["genreFieldCodeHint"] = "\$text = 'Optional. Lowercase letters, numbers, and hyphens (auto-generated from name if blank).';";
$trans["genreFieldDescription"] = "\$text = 'Description';";
$trans["genreFieldSort"] = "\$text = 'Sort Order';";
$trans["genreFieldActive"] = "\$text = 'Active (selectable & visible in OPAC)';";
$trans["genreSave"] = "\$text = 'Save';";
$trans["genreCancel"] = "\$text = 'Cancel';";
$trans["genreBackToList"] = "\$text = 'Back to Genre List';";

# Genre Management - Delete & Books
$trans["genreDelConfirmTitle"] = "\$text = 'Delete Genre';";
$trans["genreDelConfirmMsg"] = "\$text = 'Are you sure you want to delete genre \"%name%\" (%count% linked bibliographies)?';";
$trans["genreDelConfirmBtn"] = "\$text = 'Delete';";
$trans["genreBooksTitle"] = "\$text = 'Bibliographies in Genre: %name%';";
$trans["genreBooksNone"] = "\$text = 'No bibliographies are currently assigned to this genre.';";
$trans["genreColBibTitle"] = "\$text = 'Title';";
$trans["genreColBibAuthor"] = "\$text = 'Author';";
$trans["genreColBibCall"] = "\$text = 'Call Number';";
$trans["genreColBibOpac"] = "\$text = 'Show in OPAC';";

# Genre Management - Catalog Form & View Integration
$trans["biblioFieldsGenres"] = "\$text = 'Genres';";
$trans["biblioFieldsManageGenres"] = "\$text = 'Manage Genres';";
$trans["biblioFieldsNoGenres"] = "\$text = 'No active genres configured yet.';";
$trans["biblioViewGenres"] = "\$text = 'Genres';";
$trans["biblioViewGenresNone"] = "\$text = 'None assigned';";

# Genre Management - Messages & Errors
$trans["genreMsgCreated"] = "\$text = 'Genre \"%name%\" has been created.';";
$trans["genreMsgUpdated"] = "\$text = 'Genre \"%name%\" has been updated.';";
$trans["genreMsgDeleted"] = "\$text = 'Genre has been deleted.';";
$trans["genreErrNotFound"] = "\$text = 'Genre not found.';";
$trans["genreErrNameReq"] = "\$text = 'Genre name is required (max 100 characters).';";
$trans["genreErrCodeInvalid"] = "\$text = 'Code may only contain lowercase letters, numbers, and hyphens (max 40 characters).';";
$trans["genreErrDuplicateName"] = "\$text = 'Another genre with this name already exists.';";
$trans["genreErrDuplicateCode"] = "\$text = 'Another genre with this code already exists.';";
$trans["genreErrSortInvalid"] = "\$text = 'Sort order must be a whole number between -999 and 9999.';";
$trans["genreErrDescTooLong"] = "\$text = 'Description is too long (maximum 1000 characters).';";
$trans["genreErrCsrf"] = "\$text = 'The form session has expired. Please try again.';";
$trans["genreErrLoad"] = "\$text = 'Genres could not be loaded. Please ensure Bibliography Management SQL migrations have been applied.';";

# Recommendation Management - List & Forms (Cataloging)
$trans["recTitle"] = "\$text = 'Recommendation Management';";
$trans["recAddNew"] = "\$text = 'Add Recommendation';";
$trans["recFilterAll"] = "\$text = 'All';";
$trans["recStatus_Y"] = "\$text = 'Active';";
$trans["recStatus_N"] = "\$text = 'Inactive';";
$trans["recColFunction"] = "\$text = 'Function';";
$trans["recColBook"] = "\$text = 'Bibliography';";
$trans["recColBadge"] = "\$text = 'Badge';";
$trans["recColNote"] = "\$text = 'Librarian Note';";
$trans["recColSchedule"] = "\$text = 'Schedule';";
$trans["recColSort"] = "\$text = 'Order';";
$trans["recColStatus"] = "\$text = 'Status';";
$trans["recAlways"] = "\$text = 'Always';";
$trans["recHiddenInOpacWarn"] = "\$text = 'Note: Bibliography OPAC flag is off';";
$trans["recNone"] = "\$text = 'No curated recommendations found.';";
$trans["recEdit"] = "\$text = 'edit';";
$trans["recDelete"] = "\$text = 'del';";
$trans["recNewTitle"] = "\$text = 'Add Curated Recommendation';";
$trans["recEditTitle"] = "\$text = 'Edit Recommendation #%id%';";
$trans["recSearchBookHdr"] = "\$text = 'Find Bibliography to Recommend';";
$trans["recSearchPlaceholder"] = "\$text = 'Title, author, or call number...';";
$trans["recSearchBtn"] = "\$text = 'Search Catalog';";
$trans["recSelectBook"] = "\$text = 'Select Bibliography';";
$trans["recFieldBibid"] = "\$text = 'Bibliography ID (bibid)';";
$trans["recFieldBadge"] = "\$text = 'Highlight Badge';";
$trans["recFieldBadgeHint"] = "\$text = 'Optional (e.g. Staff Pick, Must Read, Book of the Month; max 60 chars).';";
$trans["recFieldNote"] = "\$text = 'Librarian Recommendation Note';";
$trans["recFieldSort"] = "\$text = 'Display Order';";
$trans["recFieldStartDt"] = "\$text = 'Start Date (optional)';";
$trans["recFieldEndDt"] = "\$text = 'End Date (optional)';";
$trans["recFieldActive"] = "\$text = 'Active (show in OPAC)';";
$trans["recSave"] = "\$text = 'Save Recommendation';";
$trans["recBackToList"] = "\$text = 'Back to Recommendations';";
$trans["recDelConfirmTitle"] = "\$text = 'Remove Recommendation';";
$trans["recDelConfirmMsg"] = "\$text = 'Remove \"%title%\" from curated recommendations? (The bibliography itself will not be deleted.)';";
$trans["recDelConfirmBtn"] = "\$text = 'Remove';";
$trans["recQuickAddLink"] = "\$text = 'Feature in OPAC Recommendations';";
$trans["recQuickEditLink"] = "\$text = 'Edit OPAC Recommendation';";

# Recommendation Management - Messages & Errors
$trans["recMsgCreated"] = "\$text = 'Recommendation for \"%title%\" has been added.';";
$trans["recMsgUpdated"] = "\$text = 'Recommendation #%id% has been updated.';";
$trans["recMsgDeleted"] = "\$text = 'Recommendation has been removed.';";
$trans["recErrNotFound"] = "\$text = 'Recommendation not found.';";
$trans["recErrBibNotFound"] = "\$text = 'Selected bibliography does not exist.';";
$trans["recErrDuplicateBib"] = "\$text = 'This bibliography already has a curated recommendation. Please edit the existing entry instead.';";
$trans["recErrBadgeTooLong"] = "\$text = 'Badge label is too long (maximum 60 characters).';";
$trans["recErrNoteTooLong"] = "\$text = 'Librarian note is too long (maximum 1000 characters).';";
$trans["recErrSortInvalid"] = "\$text = 'Display order must be a whole number between -999 and 9999.';";
$trans["recErrDateInvalid"] = "\$text = 'Dates must use YYYY-MM-DD format and End Date cannot be earlier than Start Date.';";
$trans["recErrCsrf"] = "\$text = 'The form session has expired. Please try again.';";
$trans["recErrLoad"] = "\$text = 'Recommendations could not be loaded. Please ensure Bibliography Management SQL migrations have been applied.';";

# OPAC Display
$trans["opacFeaturedHdr"] = "\$text = 'Top Rated Recommendations';";
$trans["opacFeaturedViewAll"] = "\$text = 'Browse All Top Rated & Genres';";
$trans["opacBrowseGenresHdr"] = "\$text = 'Browse by Genre';";
$trans["opacRecPageTitle"] = "\$text = 'Top Rated Books & Browse by Genre';";
$trans["opacRecDefaultBadge"] = "\$text = 'Top Rated';";
$trans["opacRecCopiesAvail"] = "\$text = '%avail% of %total% copies available';";
$trans["opacRecNoCopies"] = "\$text = 'Reference / No copies listed';";
$trans["opacGenreFilterClear"] = "\$text = 'Show Top Rated Books';";
$trans["opacGenreResultsHdr"] = "\$text = 'Books in Genre: %name%';";
$trans["opacGenreNoBooks"] = "\$text = 'No OPAC titles are currently listed under this genre.';";
$trans["opacRelatedHdr"] = "\$text = 'Similar Books by Genre';";
$trans["opacStaffPickBanner"] = "\$text = 'Top Rated Library Recommendation';";

# Top-Rated Recommendation Management (Rating-Based)
$trans["recTopSettingsHdr"] = "\$text = 'Top-Rated Recommendation Settings';";
$trans["recTopSettingsHint"] = "\$text = 'Recommendations on OPAC are generated automatically from approved member reviews sorted by highest average rating.';";
$trans["recFieldMinRating"] = "\$text = 'Minimum Average Rating (1.0 - 5.0)';";
$trans["recFieldMinReviews"] = "\$text = 'Minimum Approved Reviews';";
$trans["recFieldMaxItems"] = "\$text = 'Maximum Recommendations Shown';";
$trans["recSaveSettings"] = "\$text = 'Save Settings';";
$trans["recColRank"] = "\$text = 'Rank';";
$trans["recColRating"] = "\$text = 'Avg Rating';";
$trans["recColReviews"] = "\$text = 'Approved Reviews';";
$trans["recTopStatus_shown"] = "\$text = 'Shown in OPAC';";
$trans["recTopStatus_excluded"] = "\$text = 'Excluded by Staff';";
$trans["recTopStatus_below_threshold"] = "\$text = 'Below Threshold';";
$trans["recTopStatus_opac_off"] = "\$text = 'OPAC Hidden';";
$trans["recTopStatus_over_limit"] = "\$text = 'Over Max Limit';";
$trans["recActionExclude"] = "\$text = 'Exclude';";
$trans["recActionRestore"] = "\$text = 'Restore';";
$trans["recReviewModLink"] = "\$text = 'Moderate Reviews';";
$trans["recTopNone"] = "\$text = 'No books currently have approved member reviews.';";
$trans["recOpacNone"] = "\$text = 'No top-rated recommendations meet the library criteria yet.';";
$trans["recMsgSettingsSaved"] = "\$text = 'Recommendation settings have been updated.';";
$trans["recMsgExcluded"] = "\$text = 'Book has been excluded from OPAC recommendations.';";
$trans["recMsgRestored"] = "\$text = 'Book has been restored to OPAC recommendations.';";
$trans["recErrMinRating"] = "\$text = 'Minimum rating must be a number between 1.0 and 5.0.';";
$trans["recErrMinReviews"] = "\$text = 'Minimum approved reviews must be a whole number between 1 and 100.';";
$trans["recErrMaxItems"] = "\$text = 'Maximum items must be a whole number between 1 and 50.';";
$trans["recRatingSummary"] = "\$text = '%rating% / 5 (%count% reviews)';";
$trans["recManageLink"] = "\$text = 'Recommendation Settings';";

?>
