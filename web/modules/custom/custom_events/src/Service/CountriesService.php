<?php

namespace Drupal\custom_events\Service;

use GuzzleHttp\ClientInterface;
use Drupal\Core\Cache\CacheBackendInterface;

class CountriesService {

  public function __construct(
    protected ClientInterface $httpClient,
    protected CacheBackendInterface $cache
  ) {}

  public function getCountries(): array {
    $cid = 'custom_events:countries';


    if ($cached = $this->cache->get($cid)) {
      return $cached->data;
    }

    try {
      $response = $this->httpClient->request('GET', 'https://restcountries.com/v3.1/all', [
        'query' => ['fields' => 'name'],
      ]);

      $data = json_decode($response->getBody()->getContents(), TRUE);

      $countries = [];
      foreach ($data as $country) {
        $name = $country['name']['common'];
        $countries[$name] = $name;
      }

      asort($countries);

      $this->cache->set($cid, $countries, time() + 86400);

      return $countries;

    } catch (\Exception $e) {
      \Drupal::logger('custom_events')->error('Error fetching countries: @message', [
        '@message' => $e->getMessage(),
      ]);
      return [];
    }
  }

}