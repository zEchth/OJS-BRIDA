{{-- Metadata mesin pencari ilmiah (Highwire Press / Google Scholar dan Dublin Core) untuk artikel terbit. --}}
@php
    $firstGalley = $submission->publicGalleys->first();
    $publishedAt = $submission->published_at;
    $firstPage   = $pages?->page_start;
    $lastPage    = $pages?->page_end;
    $pdfUrl      = $firstGalley ? route('journal.article.download', [$journal, $submission->id, $firstGalley->id]) : null;
    $articleUrl  = route('journal.article', [$journal, $submission->id]);
    $licenseUrl  = $meta?->license_url;
@endphp
<meta name="citation_title" content="{{ $submission->title }}">
@foreach ($submission->contributors as $author)
    <meta name="citation_author" content="{{ $author->author_name }}">
    @if ($author->affiliation)
        <meta name="citation_author_institution" content="{{ $author->affiliation }}">
    @endif
    <meta name="DC.Creator" content="{{ $author->author_name }}">
@endforeach
@if ($publishedAt)
    <meta name="citation_publication_date" content="{{ $publishedAt->format('Y/m/d') }}">
    <meta name="DC.Date" content="{{ $publishedAt->format('Y-m-d') }}">
@endif
<meta name="citation_journal_title" content="{{ $journal->name }}">
@if ($journal->abbreviation)
    <meta name="citation_journal_abbrev" content="{{ $journal->abbreviation }}">
@endif
@if ($journal->eissn || $journal->issn)
    <meta name="citation_issn" content="{{ $journal->eissn ?: $journal->issn }}">
@endif
@if ($journal->publisher)
    <meta name="citation_publisher" content="{{ $journal->publisher }}">
    <meta name="DC.Publisher" content="{{ $journal->publisher }}">
@endif
@if ($issue)
    <meta name="citation_volume" content="{{ $issue->volume }}">
    <meta name="citation_issue" content="{{ $issue->number }}">
@endif
@if (filled($firstPage))
    <meta name="citation_firstpage" content="{{ $firstPage }}">
@endif
@if (filled($lastPage))
    <meta name="citation_lastpage" content="{{ $lastPage }}">
@endif
@if ($meta?->doi)
    <meta name="citation_doi" content="{{ $meta->doi }}">
    <meta name="DC.Identifier.DOI" content="{{ $meta->doi }}">
@endif
@if ($meta?->language)
    <meta name="citation_language" content="{{ $meta->language }}">
    <meta name="DC.Language" content="{{ $meta->language }}">
@endif
@foreach ($keywords as $keyword)
    <meta name="citation_keywords" content="{{ $keyword }}">
    <meta name="DC.Subject" content="{{ $keyword }}">
@endforeach
@if ($submission->abstract)
    <meta name="DC.Description" content="{{ \Illuminate\Support\Str::limit($submission->abstract, 500) }}">
@endif
@if ($licenseUrl)
    <meta name="DC.Rights" content="{{ $licenseUrl }}">
@endif
<meta name="DC.Title" content="{{ $submission->title }}">
<meta name="DC.Source" content="{{ $journal->name }}">
<meta name="DC.Type" content="Text.Serial.Journal">
<meta name="DC.Identifier.URI" content="{{ $articleUrl }}">
<meta name="citation_abstract_html_url" content="{{ $articleUrl }}">
@if ($pdfUrl)
    <meta name="citation_pdf_url" content="{{ $pdfUrl }}">
@endif
