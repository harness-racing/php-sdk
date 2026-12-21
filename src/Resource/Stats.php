<?php

declare(strict_types=1);

namespace HarnessRacing\Resource;

use HarnessRacing\Response;

/**
 * Statistics built nightly from the whole archive: horses, drivers and trainers, racecourses, races and markets. Analyst plan.
 */
final class Stats extends Resource
{
    // -------------------------------------------------------------------------------------------------- horses

    /** GET /v1/stats/horses/{id}/form: the form line, a rolling km time and a consistency score over the last starts (at most 20). */
    public function horseForm(string $id, ?int $starts = null): Response
    {
        return $this->call('/v1/stats/horses/{id}/form', compact('id', 'starts'));
    }

    /** GET /v1/stats/horses/{id}/km-curve: km time start by start over the career, with the fitted trend. */
    public function horseKmCurve(string $id): Response
    {
        return $this->call('/v1/stats/horses/{id}/km-curve', ['id' => $id]);
    }

    /** GET /v1/stats/horses/{id}/distances: win and place rate and km time by distance band. */
    public function horseDistances(string $id): Response
    {
        return $this->call('/v1/stats/horses/{id}/distances', ['id' => $id]);
    }

    /** GET /v1/stats/horses/{id}/racecourses: the same profile, racecourse by racecourse. */
    public function horseRacecourses(string $id): Response
    {
        return $this->call('/v1/stats/horses/{id}/racecourses', ['id' => $id]);
    }

    /** GET /v1/stats/horses/{id}/rest: how the horse runs by the days since its last start. */
    public function horseRest(string $id): Response
    {
        return $this->call('/v1/stats/horses/{id}/rest', ['id' => $id]);
    }

    /** GET /v1/stats/head-to-head: every race two horses met in, and who finished in front. */
    public function headToHead(string $a, string $b): Response
    {
        return $this->call('/v1/stats/head-to-head', compact('a', 'b'));
    }

    // -------------------------------------------------------------------------------------------------- people

    /** GET /v1/stats/drivers/{id}: strike rate, place rate and profit at final odds, for the season and the last 14 and 30 days. */
    public function driver(string $id, ?int $season = null): Response
    {
        return $this->call('/v1/stats/drivers/{id}', compact('id', 'season'));
    }

    /** GET /v1/stats/drivers/{id}/racecourses: a driver's strike rate at each racecourse. */
    public function driverRacecourses(string $id, ?int $season = null): Response
    {
        return $this->call('/v1/stats/drivers/{id}/racecourses', compact('id', 'season'));
    }

    /** GET /v1/stats/trainers/{id}: a trainer's strike rate, place rate and profit, for the season and the last 14 and 30 days. */
    public function trainer(string $id, ?int $season = null): Response
    {
        return $this->call('/v1/stats/trainers/{id}', compact('id', 'season'));
    }

    /**
     * GET /v1/stats/pairs: how a driver does for a trainer, or the best pairs in a country.
     *
     * @param string|list<string>|null $country
     */
    public function pairs(?string $driver = null, ?string $trainer = null, string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/stats/pairs', compact('driver', 'trainer', 'country', 'limit'));
    }

    // -------------------------------------------------------------------------------------------------- racecourses

    /**
     * GET /v1/stats/draw-bias: win share by starting position at a racecourse, for a distance (within 50 m) and a start.
     *
     * @param string|null $start autostart or standing
     * @param int|null    $years seasons back, at most 10
     */
    public function drawBias(string $racecourse, ?int $distance = null, ?string $start = null, ?int $years = null): Response
    {
        return $this->call('/v1/stats/draw-bias', compact('racecourse', 'distance', 'start', 'years'));
    }

    /** GET /v1/stats/start-method: autostart against standing start at a racecourse: win shares, breaks and km times. */
    public function startMethod(string $racecourse, ?int $distance = null): Response
    {
        return $this->call('/v1/stats/start-method', compact('racecourse', 'distance'));
    }

    /** GET /v1/stats/racecourses/{id}/par: the par winning km time by distance and month. */
    public function par(string $racecourse): Response
    {
        return $this->call('/v1/stats/racecourses/{id}/par', ['id' => $racecourse]);
    }

    /** GET /v1/stats/racecourses/{id}/records: the fastest winning km time at each distance and start, and the horse that set it. */
    public function records(string $racecourse): Response
    {
        return $this->call('/v1/stats/racecourses/{id}/records', ['id' => $racecourse]);
    }

    /**
     * GET /v1/stats/breaks: how often runners break into a gallop or are disqualified.
     *
     * @param string                   $by      horse, driver or racecourse
     * @param string|null              $id      one horse, driver or racecourse
     * @param string|list<string>|null $country
     */
    public function breaks(string $by, ?string $id = null, string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/stats/breaks', compact('by', 'id', 'country', 'limit'));
    }

    // -------------------------------------------------------------------------------------------------- races

    /** GET /v1/stats/races/{id}/speed: a speed figure for every runner, against the median winner at that racecourse, distance and start. */
    public function raceSpeed(string $race): Response
    {
        return $this->call('/v1/stats/races/{id}/speed', ['id' => $race]);
    }

    /** GET /v1/stats/races/{id}/form-guide: every declared runner with its form line, last figure, driver strike rate and draw share. */
    public function formGuide(string $race): Response
    {
        return $this->call('/v1/stats/races/{id}/form-guide', ['id' => $race]);
    }

    // -------------------------------------------------------------------------------------------------- markets and trends

    /**
     * GET /v1/stats/favourites: how often the favourite wins and what backing every favourite returned.
     *
     * @param string|list<string>|null $country
     */
    public function favourites(string|array|null $country = null, ?string $racecourse = null, ?int $season = null): Response
    {
        return $this->call('/v1/stats/favourites', compact('country', 'racecourse', 'season'));
    }

    /**
     * GET /v1/stats/odds-bands: runners grouped by final odds: how often each band wins against what the odds said.
     *
     * @param string|list<string>|null $country
     */
    public function oddsBands(string|array|null $country = null, ?int $season = null): Response
    {
        return $this->call('/v1/stats/odds-bands', compact('country', 'season'));
    }

    /**
     * GET /v1/stats/hot-form: drivers, trainers and horses winning most over the last 14 days.
     *
     * @param string|null              $type    driver, trainer or horse
     * @param string|list<string>|null $country
     */
    public function hotForm(?string $type = null, string|array|null $country = null, ?int $limit = null): Response
    {
        return $this->call('/v1/stats/hot-form', compact('type', 'country', 'limit'));
    }

    /**
     * GET /v1/stats/leaders: leaders by wins or prize money for a country and season.
     *
     * @param string                   $type driver, trainer or horse
     * @param string|null              $by   wins or prize
     * @param string|list<string>|null $country
     */
    public function leaders(string $type, ?string $by = null, string|array|null $country = null, ?int $season = null, ?int $limit = null): Response
    {
        return $this->call('/v1/stats/leaders', compact('type', 'by', 'country', 'season', 'limit'));
    }

    /**
     * GET /v1/stats/age-sex: win rates and km times by age and sex.
     *
     * @param string|list<string>|null $country
     */
    public function ageSex(string|array|null $country = null, ?int $season = null): Response
    {
        return $this->call('/v1/stats/age-sex', compact('country', 'season'));
    }

    /**
     * GET /v1/stats/trends: a measure year by year for a country.
     *
     * @param string                   $measure km_time, field_size, favourites or breaks
     * @param string|list<string>|null $country
     */
    public function trends(string $measure, string|array|null $country = null, ?int $from = null): Response
    {
        return $this->call('/v1/stats/trends', compact('measure', 'country', 'from'));
    }
}
