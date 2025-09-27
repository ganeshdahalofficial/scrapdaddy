@extends('layouts.app')

@section('content')
<div class="container">
    <h1>🚀 Airdrops</h1>
    <p>Curated airdrop leads from Reddit and Medium, updated live.</p>

    <div id="loading-message" style="margin-top:2rem; font-weight:bold;">Loading airdrops...</div>

    <div id="airdrop-grid" class="grid" style="margin-top:1rem;"></div>
</div>
@endsection

@push('styles')
<style>
.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1rem;
}
.card {
    background: #1e1e1e;
    padding: 1rem;
    border-radius: 8px;
    box-shadow: 0 0 10px #000;
}
.card h3 {
    font-size: 1rem;
    margin-bottom: 0.5rem;
}
.card p {
    font-size: 0.9rem;
    margin: 0.25rem 0;
}
.card a {
    color: #00ffcc;
    text-decoration: none;
    font-weight: bold;
}
.card a:hover {
    text-decoration: underline;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    console.log('Script loaded');

    const grid = document.getElementById('airdrop-grid');
    const loading = document.getElementById('loading-message');

    Promise.all([
        fetch('/airdrops/reddit').then(res => res.json()),
        fetch('/airdrops/medium').then(res => res.json())
    ])
    .then(([redditData, mediumData]) => {
        const combined = [
            ...redditData.results.map(post => ({
                title: post.title,
                source: 'Reddit',
                tag: post.subreddit,
                published: post.created,
                link: post.url
            })),
            ...mediumData.results.map(post => ({
                title: post.title,
                source: 'Medium',
                tag: post.tag,
                published: post.published,
                link: post.link
            }))
        ];

        // ✅ Deduplicate by link
        const unique = Array.from(new Map(combined.map(post => [post.link, post])).values());

        // ✅ Remove loading message
        loading.remove();

        if (unique.length === 0) {
            const msg = document.createElement('div');
            msg.textContent = 'No airdrops found.';
            msg.style.fontWeight = 'bold';
            grid.appendChild(msg);
            return;
        }

        unique
            .filter(post => typeof post.published === 'string' && post.published.length > 5)
            .sort((a, b) => new Date(b.published) - new Date(a.published))
            .forEach(post => {
                const card = document.createElement('div');
                card.className = 'card';
                card.innerHTML = `
                    <h3>${post.title}</h3>
                    <p><strong>Source:</strong> ${post.source}</p>
                    <p><strong>Tag:</strong> ${post.tag}</p>
                    <p><strong>Published:</strong> ${post.published}</p>
                    <a href="${post.link}" target="_blank">🔗 View on ${post.source}</a>
                `;
                grid.appendChild(card);
            });
    })
    .catch(err => {
        console.error('Error loading feeds:', err);
        loading.textContent = 'Error loading airdrops.';
    });
});
</script>
@endpush
