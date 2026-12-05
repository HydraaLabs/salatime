#!/usr/bin/env python3
"""Build resources/data/prayer-indexing.json: which prayer pages Google may index.

    python3 scripts/build_prayer_indexing.py search-console-impressions.json

The input is {"city": {"CC/slug": impressions}},
aggregated from Search Console page data (6 Oct - 26 Nov 2026, before the
November core update drop). Every page stays reachable; pages outside this list
are served with noindex,follow and left out of the sitemap and hreflang.

Rules:
- English is indexable everywhere (x-default).
- Other languages only where they are spoken (LANGUAGE_COUNTRIES). Search
  Console showed impressions for pairs such as Spanish/Pakistan or
  Bengali/Iraq, but at positions too low to bring visits.
- A city is indexable when its country is an OIC member, or when the city had at
  least CITY_MIN impressions in any language. All Moroccan cities stay indexed.
"""
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
CITY_MIN = 5

OIC = set('AF AL DZ AZ BH BD BJ BN BF CM TD KM CI DJ EG GA GM GN GW GY ID IR IQ JO KZ KW KG LB '
          'LY MY MV ML MR MA MZ NE NG OM PK PS QA SA SN SL SO SD SR SY TJ TG TN TR TM UG AE UZ YE'.split())
GULF = 'AE SA QA KW BH OM'.split()
LANGUAGE_COUNTRIES = {
    'ar': 'DZ BH KM DJ EG IQ JO KW LB LY MR MA OM PS QA SA SO SD SY TN AE YE TD'.split(),
    'fr': ('FR BE CH LU MC CA DZ MA TN MR SN ML NE BF CI GN TG BJ CM TD CF CG CD GA DJ KM MG '
           'BI RW SC LB HT').split(),
    'es': 'ES MA MX GT HN SV NI CR PA CU DO PR CO VE EC PE BO CL AR UY PY GQ US'.split(),
    'bn': ['BD', 'IN'] + GULF,
    'hi': ['IN', 'NP'] + GULF,
}


def main(source: str) -> None:
    impressions = json.loads(Path(source).read_text())
    countries = json.loads((ROOT / 'resources/data/prayer-cities.json').read_text())['countries']
    codes = ['MA'] + sorted(countries)

    country_locales = {}
    for code in codes:
        locales = ['en']
        for locale in ('ar', 'fr', 'es', 'bn', 'hi'):
            if code in LANGUAGE_COUNTRIES[locale]:
                locales.append(locale)
        country_locales[code] = locales

    cities = []
    for code in sorted(countries):
        for slug in countries[code]['cities']:
            if code in OIC or impressions['city'].get(f'{code}/{slug}', 0) >= CITY_MIN:
                cities.append(f'{code}/{slug}')

    data = {
        'generated_on': '2026-12-05',
        'rules': __doc__.split('Rules:')[1].strip(),
        'morocco_all_cities': True,
        'country_locales': country_locales,
        'cities': cities,
    }
    out = ROOT / 'resources/data/prayer-indexing.json'
    out.write_text(json.dumps(data, ensure_ascii=False, indent=1) + '\n')
    print(f'{len(cities)} world cities, {sum(map(len, country_locales.values()))} country/locale pairs -> {out}')


if __name__ == '__main__':
    main(sys.argv[1])
