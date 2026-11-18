package service

import "regexp"

var regexpCache = map[string]*regexp.Regexp{}

func getRegexp(pattern string) *regexp.Regexp {
	if re, ok := regexpCache[pattern]; ok {
		return re
	}
	re := regexp.MustCompile(pattern)
	regexpCache[pattern] = re
	return re
}
