@extends('layouts.app')

@section('content')
    <div class="container">
        <h1>💰 CryptoDash</h1>
        <input type="text" id="search" placeholder="Search coin..." style="padding:0.5rem;width:100%;margin-bottom:1rem;font-size:1rem;">
        <div class="grid" id="grid"></div>
        <div class="pagination">
            <button id="prev">Previous</button>
            <button id="next">Next</button>
        </div>
    </div>

    <!-- Updated Modal -->
    <div id="modal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);z-index:1000;">
        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%, -50%);background:#1e1e1e;padding:2rem;border-radius:8px;box-shadow:0 0 20px #000;width:90%;max-width:600px;max-height:90vh;overflow-y:auto;">
            <button onclick="closeModal()" style="position:absolute;top:10px;right:10px;background:none;border:none;font-size:1.5rem;color:#eee;cursor:pointer;">&times;</button>
            <h2 id="modal-title"></h2>
            <p id="modal-price"></p>
            <p id="modal-change"></p>
            <p id="modal-volume"></p>
            <canvas id="candleChart" width="500" height="300"></canvas>
        </div>
    </div>
    <div class="performers" style="margin-top:2rem;">
    <h3>📈 Highest Performers (24h)</h3>
    <table style="width:100%;border-collapse:collapse;margin-top:1rem;">
        <thead>
            <tr style="background:#333;color:#eee;">
                <th style="padding:0.5rem;text-align:left;">Symbol</th>
                <th style="padding:0.5rem;text-align:right;">Price (USD)</th>
                <th style="padding:0.5rem;text-align:right;">24h Change (%)</th>
            </tr>
        </thead>
        <tbody id="top-performers">
            <!-- Rows will be injected here -->
        </tbody>
    </table>
</div>

<div class="losers" style="margin-top:2rem;">
    <h3>📉 Top Losers (24h)</h3>
    <table style="width:100%;border-collapse:collapse;margin-top:1rem;">
        <thead>
            <tr style="background:#333;color:#eee;">
                <th style="padding:0.5rem;text-align:left;">Symbol</th>
                <th style="padding:0.5rem;text-align:right;">Price (USD)</th>
                <th style="padding:0.5rem;text-align:right;">24h Change (%)</th>
            </tr>
        </thead>
        <tbody id="top-losers">
            <!-- Rows will be injected here -->
        </tbody>
    </table>
</div>




    <style>
        .container {
            max-width: 1200px;
            margin: auto;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        .card {
            background: #1e1e1e;
            padding: 1rem;
            border-radius: 8px;
            box-shadow: 0 0 10px #000;
            cursor: pointer;
        }
        
        .card h2 {
            margin: 0;
            font-size: 1.2rem;
        }
        .card p {
            margin: 0.5rem 0 0;
            font-size: 1rem;
        }
        .pagination {
            margin-top: 1rem;
            text-align: center;
        }
        .pagination button {
            background: #333;
            color: #eee;
            border: none;
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 4px;
            cursor: pointer;
        }
        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        thead th:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        thead th:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

    </style>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let allCoins = [];
        let filteredCoins = [];
        let currentPage = 0;
        const pageSize = 12;
        let chart;

        function fetchAllCoins() {
            fetch('/all-coins')
                .then(res => res.json())
                .then(data => {
                    allCoins = data;
                    applySearch();
                    renderTopPerformers();
                    renderTopLosers();
                });
        }
     function renderTopPerformers() {
    const tbody = document.getElementById('top-performers');
    tbody.innerHTML = '';

    const sorted = [...allCoins]
        .filter(c => typeof c.change === 'number')
        .sort((a, b) => b.change - a.change)
        .slice(0, 5); // top 5 gainers

    sorted.forEach(coin => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="padding:0.5rem;">${coin.symbol}</td>
            <td style="padding:0.5rem;text-align:right;">${coin.price}</td>
            <td style="padding:0.5rem;text-align:right;color:${coin.change >= 0 ? '#00ffcc' : '#ff6666'};">
                ${coin.change >= 0 ? '+' : ''}${coin.change}%
            </td>
        `;
        tbody.appendChild(row);
    });
}

function renderTopLosers() {
    const tbody = document.getElementById('top-losers');
    tbody.innerHTML = '';

    const sorted = [...allCoins]
        .filter(c => typeof c.change === 'number')
        .sort((a, b) => a.change - b.change)
        .slice(0, 5); // bottom 5 performers

    sorted.forEach(coin => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="padding:0.5rem;">${coin.symbol}</td>
            <td style="padding:0.5rem;text-align:right;">${coin.price}</td>
            <td style="padding:0.5rem;text-align:right;color:${coin.change >= 0 ? '#00ffcc' : '#ff6666'};">
                ${coin.change >= 0 ? '+' : ''}${coin.change}%
            </td>
        `;
        tbody.appendChild(row);
    });
}



        function renderCoins() {
            const grid = document.getElementById('grid');
            grid.innerHTML = '';

            const start = currentPage * pageSize;
            const end = start + pageSize;
            const coinsToShow = filteredCoins.slice(start, end);

            coinsToShow.forEach(coin => {
                const div = document.createElement('div');
                div.className = 'card';
                div.innerHTML = `
                    <h2>${coin.symbol}</h2>
                    <p class="price">${coin.price} USD</p>
                `;
                div.onclick = () => openModal(coin);
                grid.appendChild(div);
            });

            document.getElementById('prev').disabled = currentPage === 0;
            document.getElementById('next').disabled = end >= filteredCoins.length;
        }

        function openModal(coin) {
            document.getElementById('modal-title').innerText = coin.symbol;
            document.getElementById('modal-price').innerText = `Price: ${coin.price} USD`;
            document.getElementById('modal-change').innerText = `24h Change: ${coin.change}%`;
            document.getElementById('modal-volume').innerText = `Volume: ${coin.volume}`;

            document.getElementById('modal').style.display = 'block';
            loadCandleChart(coin.symbol);
        }

        
        function closeModal() {
            document.getElementById('modal').style.display = 'none';
            if (chart) chart.destroy();
        }

        function loadCandleChart(symbol) {
            fetch(`https://api.binance.com/api/v3/klines?symbol=${symbol}USDT&interval=1m&limit=30`)
                .then(res => res.json())
                .then(data => {
                    const ctx = document.getElementById('candleChart').getContext('2d');
                    const labels = data.map(d => new Date(d[0]).toLocaleTimeString());
                    const prices = data.map(d => parseFloat(d[4]));

                    chart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: `${symbol} Price`,
                                data: prices,
                                borderColor: '#00ffcc',
                                backgroundColor: 'rgba(0,255,204,0.1)',
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                x: { display: true },
                                y: { display: true }
                            }
                        }
                    });
                });
        }

        function applySearch() {
            const query = document.getElementById('search').value.toUpperCase();
            filteredCoins = allCoins.filter(c => c.symbol.startsWith(query));
            currentPage = 0;
            renderCoins();
        }

        document.getElementById('search').addEventListener('input', applySearch);
        document.getElementById('prev').addEventListener('click', () => {
            if (currentPage > 0) {
                currentPage--;
                renderCoins();
            }
        });
        document.getElementById('next').addEventListener('click', () => {
            if ((currentPage + 1) * pageSize < filteredCoins.length) {
                currentPage++;
                renderCoins();
            }
        });

        fetchAllCoins();
        setInterval(fetchAllCoins, 15000);
    </script>
@endsection