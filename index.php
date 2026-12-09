<?php
/**
 * Copyright (c) 2020 Nat Taylor.
 *
 * Publish LTV-WSDTH03 observations from La Crosse View to Weather Underground PWS
 */

require_once __DIR__ . '/vendor/autoload.php';
require_once 'config.php';

$pws = new \App\WeatherUndergroudPws();

// The timestamp of the most recent upload to PWS
// A newly registered station has no observations yet; fall back to the last hour
try {
    $observations = $pws->getCurrent($config->apiKey, $config->stationId)->observations ?? [];
} catch (\Throwable $e) {
    $observations = [];
}
$latest = $observations
    ? strval(max(array_map(function($o) {return $o->epoch;}, $observations)))
    : strval(time() - 3600);

$ws = new \App\WeatherStation();

$ws->login($config->email, $config->password);

// Retrieve the feed of the observations since the most recent upload
$feed = $ws->getFeed(['device_id' => $config->deviceId, 'from' => $latest]);

// Transform the feed to data structure like {"columns"->[columns], "index"->[timestamps], "data"->[samples]}
$split = $ws->toSplit($feed);

// Upload each observation
foreach ($split->index as $i => $ts)
{
    $params = [];
    // Special date format for PWS upload protocol
    $params['dateutc'] = urlencode(date("Y-m-d H:i:s", $split->index[$i]));
    // Look fields up by name: column order varies, and devices without
    // a wind sensor would otherwise upload wrong values
    $col = array_flip($split->columns);
    $row = $split->data[$i];
    // TODO: Configurable units
    if (isset($col['WindHeading'])) $params['winddir'] = $row[$col['WindHeading']];
    if (isset($col['WindSpeed']))   $params['windspeedmph'] = $row[$col['WindSpeed']] / 1.609;
    if (isset($col['Temperature'])) $params['tempf'] = $row[$col['Temperature']] * 9/5 + 32;
    if (isset($col['Humidity']))    $params['humidity'] = $row[$col['Humidity']];
    echo $pws->update($config->stationId, $config->key, $params).PHP_EOL;
}
