<!DOCTYPE html>
<html lang="bn"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $m->company->name ?? '' }}</title>
<meta property="og:title" content="{{ $m->company->name ?? '' }}">
<meta property="og:type" content="{{ $m->type === 'video' ? 'video.other' : 'website' }}">
<meta property="og:url" content="{{ $m->url() }}">
@if($m->type === 'image')<meta property="og:image" content="{{ $m->fileUrl() }}"><meta name="twitter:card" content="summary_large_image">
@else<meta property="og:video" content="{{ $m->fileUrl() }}"><meta property="og:video:type" content="video/mp4">@endif
<style>body{margin:0;background:#111;display:flex;min-height:100vh;align-items:center;justify-content:center;font-family:system-ui}img,video{max-width:100%;max-height:100vh}</style>
</head><body>
@if($m->type === 'image')<img src="/{{ $m->path }}" alt="">
@else<video src="/{{ $m->path }}" controls autoplay playsinline></video>@endif
</body></html>
