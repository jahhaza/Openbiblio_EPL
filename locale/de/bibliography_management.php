<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

/* Bibliography Management - Genre Management & Recommendation Management (DE) */

# Navigation
$trans["genreNav"] = "\$text = 'Genre-Verwaltung';";
$trans["genreNewNav"] = "\$text = 'Neues Genre';";
$trans["genreEditNav"] = "\$text = 'Genre bearbeiten';";
$trans["genreBooksNav"] = "\$text = 'Medien im Genre';";
$trans["recNav"] = "\$text = 'Empfehlungen';";
$trans["recNewNav"] = "\$text = 'Empfehlung hinzufügen';";
$trans["recEditNav"] = "\$text = 'Empfehlung bearbeiten';";
$trans["opacRecNav"] = "\$text = 'Empfehlungen & Genres';";

# Genre Management - List & Common
$trans["genreTitle"] = "\$text = 'Genre-Verwaltung';";
$trans["genreAddNew"] = "\$text = 'Neues Genre hinzufügen';";
$trans["genreFilterAll"] = "\$text = 'Alle';";
$trans["genreStatus_Y"] = "\$text = 'Aktiv';";
$trans["genreStatus_N"] = "\$text = 'Inaktiv';";
$trans["genreColFunction"] = "\$text = 'Funktion';";
$trans["genreColName"] = "\$text = 'Genre-Name';";
$trans["genreColCode"] = "\$text = 'Code / Slug';";
$trans["genreColDescription"] = "\$text = 'Beschreibung';";
$trans["genreColSort"] = "\$text = 'Reihenfolge';";
$trans["genreColBooks"] = "\$text = 'Medien';";
$trans["genreColStatus"] = "\$text = 'Status';";
$trans["genreEdit"] = "\$text = 'bearb.';";
$trans["genreDelete"] = "\$text = 'löschen';";
$trans["genreViewBooks"] = "\$text = 'Medien zeigen';";
$trans["genreNone"] = "\$text = 'Keine Genres gefunden.';";

# Genre Management - Form
$trans["genreNewTitle"] = "\$text = 'Neues Genre hinzufügen';";
$trans["genreEditTitle"] = "\$text = 'Genre bearbeiten: %name%';";
$trans["genreFieldName"] = "\$text = 'Genre-Name';";
$trans["genreFieldCode"] = "\$text = 'Code / Slug';";
$trans["genreFieldCodeHint"] = "\$text = 'Optional. Kleinbuchstaben, Zahlen und Bindestriche (wird automatisch erzeugt, wenn leer).';";
$trans["genreFieldDescription"] = "\$text = 'Beschreibung';";
$trans["genreFieldSort"] = "\$text = 'Reihenfolge';";
$trans["genreFieldActive"] = "\$text = 'Aktiv (im Katalog und OPAC sichtbar)';";
$trans["genreSave"] = "\$text = 'Speichern';";
$trans["genreCancel"] = "\$text = 'Abbrechen';";
$trans["genreBackToList"] = "\$text = 'Zurück zur Genre-Liste';";

# Genre Management - Delete & Books
$trans["genreDelConfirmTitle"] = "\$text = 'Genre löschen';";
$trans["genreDelConfirmMsg"] = "\$text = 'Möchten Sie das Genre \"%name%\" wirklich löschen (%count% verknüpfte Medien)?';";
$trans["genreDelConfirmBtn"] = "\$text = 'Löschen';";
$trans["genreBooksTitle"] = "\$text = 'Medien im Genre: %name%';";
$trans["genreBooksNone"] = "\$text = 'Diesem Genre sind derzeit keine Medien zugeordnet.';";
$trans["genreColBibTitle"] = "\$text = 'Titel';";
$trans["genreColBibAuthor"] = "\$text = 'Autor';";
$trans["genreColBibCall"] = "\$text = 'Standort';";
$trans["genreColBibOpac"] = "\$text = 'Im OPAC zeigen';";

# Genre Management - Catalog Form & View Integration
$trans["biblioFieldsGenres"] = "\$text = 'Genres';";
$trans["biblioFieldsManageGenres"] = "\$text = 'Genres verwalten';";
$trans["biblioFieldsNoGenres"] = "\$text = 'Noch keine aktiven Genres vorhanden.';";
$trans["biblioViewGenres"] = "\$text = 'Genres';";
$trans["biblioViewGenresNone"] = "\$text = 'Keine zugeordnet';";

# Genre Management - Messages & Errors
$trans["genreMsgCreated"] = "\$text = 'Genre \"%name%\" wurde erstellt.';";
$trans["genreMsgUpdated"] = "\$text = 'Genre \"%name%\" wurde aktualisiert.';";
$trans["genreMsgDeleted"] = "\$text = 'Genre wurde gelöscht.';";
$trans["genreErrNotFound"] = "\$text = 'Genre nicht gefunden.';";
$trans["genreErrNameReq"] = "\$text = 'Genre-Name ist erforderlich (max. 100 Zeichen).';";
$trans["genreErrCodeInvalid"] = "\$text = 'Der Code darf nur Kleinbuchstaben, Zahlen und Bindestriche enthalten (max. 40 Zeichen).';";
$trans["genreErrDuplicateName"] = "\$text = 'Ein Genre mit diesem Namen existiert bereits.';";
$trans["genreErrDuplicateCode"] = "\$text = 'Ein Genre mit diesem Code existiert bereits.';";
$trans["genreErrSortInvalid"] = "\$text = 'Die Reihenfolge muss eine ganze Zahl zwischen -999 und 9999 sein.';";
$trans["genreErrDescTooLong"] = "\$text = 'Die Beschreibung ist zu lang (maximal 1000 Zeichen).';";
$trans["genreErrCsrf"] = "\$text = 'Das Formular ist abgelaufen. Bitte erneut versuchen.';";
$trans["genreErrLoad"] = "\$text = 'Genres konnten nicht geladen werden. Bitte SQL-Migrationen prüfen.';";

# Recommendation Management - List & Forms (Cataloging)
$trans["recTitle"] = "\$text = 'Empfehlungsverwaltung';";
$trans["recAddNew"] = "\$text = 'Empfehlung hinzufügen';";
$trans["recFilterAll"] = "\$text = 'Alle';";
$trans["recStatus_Y"] = "\$text = 'Aktiv';";
$trans["recStatus_N"] = "\$text = 'Inaktiv';";
$trans["recColFunction"] = "\$text = 'Funktion';";
$trans["recColBook"] = "\$text = 'Medium';";
$trans["recColBadge"] = "\$text = 'Kennzeichnung';";
$trans["recColNote"] = "\$text = 'Empfehlungsnotiz';";
$trans["recColSchedule"] = "\$text = 'Zeitraum';";
$trans["recColSort"] = "\$text = 'Reihenfolge';";
$trans["recColStatus"] = "\$text = 'Status';";
$trans["recAlways"] = "\$text = 'Dauerhaft';";
$trans["recHiddenInOpacWarn"] = "\$text = 'Hinweis: Im OPAC ausgeblendet';";
$trans["recNone"] = "\$text = 'Keine Empfehlungen vorhanden.';";
$trans["recEdit"] = "\$text = 'bearb.';";
$trans["recDelete"] = "\$text = 'löschen';";
$trans["recNewTitle"] = "\$text = 'Empfehlung hinzufügen';";
$trans["recEditTitle"] = "\$text = 'Empfehlung Nr. %id% bearbeiten';";
$trans["recSearchBookHdr"] = "\$text = 'Medium im Katalog suchen';";
$trans["recSearchPlaceholder"] = "\$text = 'Titel, Autor oder Standort...';";
$trans["recSearchBtn"] = "\$text = 'Suchen';";
$trans["recSelectBook"] = "\$text = 'Medium auswählen';";
$trans["recFieldBibid"] = "\$text = 'Medien-ID (bibid)';";
$trans["recFieldBadge"] = "\$text = 'Badge / Label';";
$trans["recFieldBadgeHint"] = "\$text = 'Optional (z. B. Tipp der Redaktion, Buch des Monats; max. 60 Zeichen).';";
$trans["recFieldNote"] = "\$text = 'Empfehlungstext der Bibliothek';";
$trans["recFieldSort"] = "\$text = 'Anzeigereihenfolge';";
$trans["recFieldStartDt"] = "\$text = 'Startdatum (optional)';";
$trans["recFieldEndDt"] = "\$text = 'Enddatum (optional)';";
$trans["recFieldActive"] = "\$text = 'Aktiv (im OPAC anzeigen)';";
$trans["recSave"] = "\$text = 'Empfehlung speichern';";
$trans["recBackToList"] = "\$text = 'Zurück zur Übersicht';";
$trans["recDelConfirmTitle"] = "\$text = 'Empfehlung entfernen';";
$trans["recDelConfirmMsg"] = "\$text = 'Empfehlung für \"%title%\" wirklich entfernen? (Das Medium selbst bleibt erhalten.)';";
$trans["recDelConfirmBtn"] = "\$text = 'Entfernen';";
$trans["recQuickAddLink"] = "\$text = 'Als OPAC-Empfehlung hervorheben';";
$trans["recQuickEditLink"] = "\$text = 'OPAC-Empfehlung bearbeiten';";

# Recommendation Management - Messages & Errors
$trans["recMsgCreated"] = "\$text = 'Empfehlung für \"%title%\" wurde hinzugefügt.';";
$trans["recMsgUpdated"] = "\$text = 'Empfehlung Nr. %id% wurde aktualisiert.';";
$trans["recMsgDeleted"] = "\$text = 'Empfehlung wurde entfernt.';";
$trans["recErrNotFound"] = "\$text = 'Empfehlung nicht gefunden.';";
$trans["recErrBibNotFound"] = "\$text = 'Das ausgewählte Medium existiert nicht.';";
$trans["recErrDuplicateBib"] = "\$text = 'Für dieses Medium gibt es bereits eine Empfehlung. Bitte bearbeiten Sie den vorhandenen Eintrag.';";
$trans["recErrBadgeTooLong"] = "\$text = 'Das Label ist zu lang (maximal 60 Zeichen).';";
$trans["recErrNoteTooLong"] = "\$text = 'Der Empfehlungstext ist zu lang (maximal 1000 Zeichen).';";
$trans["recErrSortInvalid"] = "\$text = 'Die Reihenfolge muss eine ganze Zahl zwischen -999 und 9999 sein.';";
$trans["recErrDateInvalid"] = "\$text = 'Datumsangaben müssen im Format JJJJ-MM-TT vorliegen (Enddatum >= Startdatum).';";
$trans["recErrCsrf"] = "\$text = 'Das Formular ist abgelaufen. Bitte erneut versuchen.';";
$trans["recErrLoad"] = "\$text = 'Empfehlungen konnten nicht geladen werden. Bitte SQL-Migrationen prüfen.';";

# OPAC Display
$trans["opacFeaturedHdr"] = "\$text = 'Am besten bewertete Empfehlungen';";
$trans["opacFeaturedViewAll"] = "\$text = 'Alle Top-Bewertungen & Genres entdecken';";
$trans["opacBrowseGenresHdr"] = "\$text = 'Nach Genre stöbern';";
$trans["opacRecPageTitle"] = "\$text = 'Top bewertete Medien & Genres';";
$trans["opacRecDefaultBadge"] = "\$text = 'Top bewertet';";
$trans["opacRecCopiesAvail"] = "\$text = '%avail% von %total% Exemplaren verfügbar';";
$trans["opacRecNoCopies"] = "\$text = 'Präsenzbestand / Keine Exemplare';";
$trans["opacGenreFilterClear"] = "\$text = 'Top-Bewertungen anzeigen';";
$trans["opacGenreResultsHdr"] = "\$text = 'Medien im Genre: %name%';";
$trans["opacGenreNoBooks"] = "\$text = 'In diesem Genre sind derzeit keine OPAC-Titel gelistet.';";
$trans["opacRelatedHdr"] = "\$text = 'Ähnliche Medien nach Genre';";
$trans["opacStaffPickBanner"] = "\$text = 'Top bewertete Empfehlung';";

# Top-Rated Recommendation Management (Rating-Based)
$trans["recTopSettingsHdr"] = "\$text = 'Einstellungen für Top-Bewertungen';";
$trans["recTopSettingsHint"] = "\$text = 'Empfehlungen im OPAC werden automatisch aus freigegebenen Bewertungen nach höchster Durchschnittsbewertung erstellt.';";
$trans["recFieldMinRating"] = "\$text = 'Mindestbewertung (1.0 - 5.0)';";
$trans["recFieldMinReviews"] = "\$text = 'Mindestanzahl Bewertungen';";
$trans["recFieldMaxItems"] = "\$text = 'Maximale Anzahl Empfehlungen';";
$trans["recSaveSettings"] = "\$text = 'Einstellungen speichern';";
$trans["recColRank"] = "\$text = 'Rang';";
$trans["recColRating"] = "\$text = 'Ø Bewertung';";
$trans["recColReviews"] = "\$text = 'Freigegebene Bewertungen';";
$trans["recTopStatus_shown"] = "\$text = 'Im OPAC sichtbar';";
$trans["recTopStatus_excluded"] = "\$text = 'Ausgeschlossen';";
$trans["recTopStatus_below_threshold"] = "\$text = 'Unter Schwellenwert';";
$trans["recTopStatus_opac_off"] = "\$text = 'OPAC ausgeblendet';";
$trans["recTopStatus_over_limit"] = "\$text = 'Über Limit';";
$trans["recActionExclude"] = "\$text = 'Ausschließen';";
$trans["recActionRestore"] = "\$text = 'Wiederherstellen';";
$trans["recReviewModLink"] = "\$text = 'Bewertungen moderieren';";
$trans["recTopNone"] = "\$text = 'Derzeit gibt es keine Medien mit freigegebenen Bewertungen.';";
$trans["recOpacNone"] = "\$text = 'Derzeit erfüllen keine Medien die Empfehlungskriterien.';";
$trans["recMsgSettingsSaved"] = "\$text = 'Empfehlungseinstellungen wurden gespeichert.';";
$trans["recMsgExcluded"] = "\$text = 'Medium wurde aus den OPAC-Empfehlungen ausgeschlossen.';";
$trans["recMsgRestored"] = "\$text = 'Medium wurde für OPAC-Empfehlungen wiederhergestellt.';";
$trans["recErrMinRating"] = "\$text = 'Die Mindestbewertung muss zwischen 1.0 und 5.0 liegen.';";
$trans["recErrMinReviews"] = "\$text = 'Die Mindestanzahl Bewertungen muss zwischen 1 und 100 liegen.';";
$trans["recErrMaxItems"] = "\$text = 'Die maximale Anzahl muss zwischen 1 und 50 liegen.';";
$trans["recRatingSummary"] = "\$text = '%rating% / 5 (%count% Bewertungen)';";
$trans["recManageLink"] = "\$text = 'Empfehlungseinstellungen';";

?>
