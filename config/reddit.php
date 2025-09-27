<?php

return [
    'client_id' => env('REDDIT_CLIENT_ID'),
    'client_secret' => env('REDDIT_CLIENT_SECRET'),
    'username' => env('REDDIT_USERNAME'),
    'password' => env('REDDIT_PASSWORD'),
    'user_agent' => env('REDDIT_USER_AGENT', 'savage-scraper:v1 (by /u/you)'),

    // Focused keyword buckets
    'keywords' => [
  // Testnet / faucets
  'testnet', 'faucet', 'faucet claim', 'testnet launch', 'testnet live',

  // Airdrops / drops
  'airdrop', 'claim now', 'claim', 'airdrop live', 'drop', 'free token',

  // Exchange promos / trial credits
  'trial', 'trial funds', 'trial credit', 'bonus', 'promotion', 'signup bonus',
  'welcome bonus', 'free crypto', 'voucher', 'deposit bonus'
]
,

    'subreddits' => [
        'airdrops', 'DeFiAirdrops', 'CryptoAirdropsHunters',
        'CryptoCurrency', 'CryptoMarkets', 'CryptoDev',
        'Ethereum', 'Solana', 'Avalanche', 'Arbitrum', 'Optimism', 'Starknet',
        'zksync', 'LayerZero_Labs', 'SuiNetwork', 'Aptos', 'SeiNetwork', 'Blast_L2',
        'Binance', 'CoinBase', 'Kraken', 'OKX', 'Bybit'
    ],

    'comment' => [
        'enabled' => true,
        'max_posts_for_comments' => 5,   // only fetch comments for top 5 posts
        'top_comments' => 3,             // top 3 comments only
        'comments_cache_ttl_minutes' => 360, // 6 hours
        'token_ttl_seconds' => 250,      // reddit tokens expire ~3600s
        'throttle_ms' => 300,            // 300ms between comment fetches
    ],
];
