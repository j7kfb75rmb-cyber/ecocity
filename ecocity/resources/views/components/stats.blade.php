<section class="stats" aria-labelledby="stats-title">
    <div class="container">
        <h2 id="stats-title">EcoCity в цифрах</h2>
        <ul class="stats-grid">
            <li><span class="num">{{ number_format($stats['users'], 0, ',', ' ') }}</span> волонтёров на платформе</li>
            <li><span class="num">{{ number_format($stats['teams'], 0, ',', ' ') }}</span> активных команд</li>
            <li><span class="num">{{ number_format($stats['events'], 0, ',', ' ') }}</span> завершённых мероприятий</li>
            <li><span class="num">{{ number_format($stats['attended'], 0, ',', ' ') }}</span> участий в мероприятиях</li>
        </ul>
    </div>
</section>