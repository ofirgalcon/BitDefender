#!/bin/bash

# bitdefender controller
CTL="${BASEURL}index.php?/module/bitdefender/"

# Remove old bash script if it exists
rm -f "${MUNKIPATH}preflight.d/bitdefender.sh"

# Get the scripts in the proper directories
"${CURL[@]}" "${CTL}get_script/bitdefender.py" -o "${MUNKIPATH}preflight.d/bitdefender.py"

# Check exit status of curl
if [ $? = 0 ]; then
	# Make executable
	chmod a+x "${MUNKIPATH}preflight.d/bitdefender.py"

	# Set preference to include this file in the preflight check
	setreportpref "bitdefender" "${CACHEPATH}bitdefender.txt"

else
	echo "Failed to download all required components!"
	rm -f "${MUNKIPATH}preflight.d/bitdefender.py"

	# Signal that we had an error
	ERR=1
fi
