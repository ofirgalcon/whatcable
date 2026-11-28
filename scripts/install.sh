#!/bin/bash

# whatcable controller
CTL="${BASEURL}index.php?/module/whatcable/"

# Get the script in the proper directory
"${CURL[@]}" "${CTL}get_script/whatcable.py" -o "${MUNKIPATH}preflight.d/whatcable"

# Check exit status of curl
if [ $? = 0 ]; then
	chmod a+x "${MUNKIPATH}preflight.d/whatcable"
	setreportpref "whatcable" "${CACHEPATH}whatcable.plist"
else
	echo "Failed to download all required components!"
	rm -f "${MUNKIPATH}preflight.d/whatcable"
	ERR=1
fi
