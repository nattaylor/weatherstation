# Weather Station

Publish LTV-WSDTH03 observations from La Crosse View to Weather Underground PWS

## Installation

1. Deploy to a server that runs PHP
2. Run `composer --no-dev update`
2. Rename `config.sample.php` to `config.php`
3. Configure the variables in `config.php`
    * "email" - La Crosse View email
    * "password" - La Crosse View password
    * "deviceId" - The weather station's id (see `getLocations()` and `getDevices()`)
    * "stationId" - Your Weather Underground station ID
    * "key" - Your Weather Underground station key
    * "apiKey" - Your Weather Underground PWS api key
4. Configure an every minute CRON to run `php -f /path/to/index.php`

## Thanks

Thanks to https://github.com/dbconfession78/py_weather_station for publishing the La Crosse View API details.

## Troubleshooting

**HTML "404 Not Found" from `ingv2.lacrossetechnology.com`** (shows up as `Attempt to assign property "device_id" on string`): the La Crosse View servers reject requests that carry php-curl-class's default User-Agent, even when the URL and token are valid. `WeatherStation` now sends an okhttp User-Agent, the same HTTP client the La Crosse View Android app uses, which restores normal JSON responses. If the 404s come back, the server-side filtering has probably changed again.

**Finding `deviceId`**: it is the top-level `id` of an item returned by `getDevices()` (the device association), not the nested `sensor.id`. Display units such as the C84428 can show up as their own device with only indoor readings; add your outdoor sensors in the La Crosse View app so they appear as separate devices.
