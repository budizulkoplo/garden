<div class="footer">
    <div class="pull-right">
        <time id="gardenFooterClock" aria-label="Waktu saat ini"></time>
    </div>
    <div>
        <strong>Jungle Ecosystem &amp; Daisy Group</strong>
    </div>
</div>
<script>
    (function () {
        const clock = document.getElementById('gardenFooterClock');
        if (!clock) return;

        const formatter = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Bangkok',
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        });
        const updateClock = () => {
            const parts = Object.fromEntries(formatter.formatToParts(new Date()).map(({ type, value }) => [type, value]));
            clock.textContent = `${parts.weekday}, ${parts.day} ${parts.month} ${parts.year} ${parts.hour}.${parts.minute}.${parts.second}`;
        };

        updateClock();
        window.setInterval(updateClock, 1000);
    }());
</script>
