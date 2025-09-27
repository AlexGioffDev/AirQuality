<?php
require __DIR__ . '/inc/functions.inc.php';
$city = null;
if (!empty($_GET['city'])) {
    $city = $_GET['city'];
}
$cityInformation = [];
if (!empty($city)) {
    $cities = json_decode(
        file_get_contents(__DIR__ . '/data/index.json'),
        true
    );
    $filename = null;
    foreach ($cities as $city_data) {
        if ($city_data['city'] === $city) {
            $filename = $city_data['filename'];
            $cityInformation = $city_data;
            break;
        }
    }
}

if (!empty($filename)) {
    $data = json_decode(file_get_contents('compress.bzip2://' . __DIR__ . '/data/' . $filename), true)['results'];

    $units = [
        'pm25' => null,
        'pm10' => null
    ];
    foreach ($data as $result) {
        if (!empty($units['pm25']) && !empty($units['pm10'])) break;
        if ($result['parameter'] === 'pm25') {
            $units['pm25'] = $result['unit'];
        }
        if ($result['parameter'] === 'pm10') {
            $units['pm10'] = $result['unit'];
        }
    }

    $stats = [];

    foreach ($data as $result) {
        if ($result['parameter'] !== 'pm25' && $result['parameter'] !== 'pm10') continue;
        if ($result['value'] < 0) continue;
        $month = substr($result['date']['local'], 0, 7);
        if (!isset($stats[$month])) {
            $stats[$month] = [
                'pm25' => [],
                'pm10' => []
            ];
        }
        $stats[$month][$result['parameter']][] = $result['value'];
    }
}

?>
<?php include __DIR__ . '/views/header.inc.php' ?>
<?php if (empty($city)): ?>
    <p>The city could not be loaded.</p>
<?php else: ?>
    <h1><?= e($cityInformation['city']); ?> <?= e($cityInformation['flag']); ?></h1>
    <?php if (!empty($stats)): ?>
        <canvas id='aqi-chart' style="width: 300px; height: 200px;"></canvas>
        <?php
        $labels = array_keys($stats);
        sort($labels);

        $pm25 = [];
        $pm10 = [];
        foreach ($labels as $label) {
            $measurements = $stats[$label];
            if (count($measurements['pm25']) !== 0) {
                $pm25[] = round(array_sum($measurements['pm25']) / count($measurements['pm25']), 5);
            } else {
                $pm25[] = 0;
            }

            if (count($measurements['pm10']) !== 0) {
                $pm10[] = round(array_sum($measurements['pm10']) / count($measurements['pm10']), 5);
            } else {
                $pm10[] = 0;
            }
        };

        ?>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const ctx = document.getElementById('aqi-chart');
                const chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: <?= json_encode($labels); ?>,
                        datasets: [{
                            label: <?= json_encode("AQI, PM2.5 in {$units['pm25']}"); ?>,
                            data: <?= json_encode($pm25); ?>,
                            fill: false,
                            borderColor: 'rgb(75, 192, 192)',
                            tension: 0.1
                        }, {
                            label: <?= json_encode("AQI, PM10 in {$units['pm10']}"); ?>,
                            data: <?= json_encode($pm10); ?>,
                            fill: false,
                            borderColor: 'rgba(139, 8, 126, 0.88)',
                            tension: 0.1
                        }]
                    },
                    options: {
                        onClick: (e) => {
                            const canvasPosition = getRelativePosition(e, chart);

                            const dataX = chart.scales.x.getValueForPixel(canvasPosition.x);
                            const dataY = chart.scales.y.getValueForPixel(canvasPosition.y);
                        }
                    }
                });
            });
        </script>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th>PM 2.5 Concentration</th>
                    <th>PM 10 Concentration</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats as $month => $measurements): ?>
                    <tr>
                        <th><?= e($month); ?></th>
                        <td>
                            <?php if (count($measurements['pm25']) !== 0): ?>
                                <?= e(round(array_sum($measurements['pm25']) / count($measurements['pm25']), 2)); ?>
                                <?= e($units['pm25']) ?>
                            <?php else: ?>
                                <i>No Data availabel</i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (count($measurements['pm10']) !== 0): ?>
                                <?= e(round(array_sum($measurements['pm10']) / count($measurements['pm10']), 2)); ?>
                                <?= e($units['pm10']) ?>
                            <?php else: ?>
                                <i>No Data availabel</i>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>




<?php



include __DIR__ . '/views/footer.inc.php' ?>
