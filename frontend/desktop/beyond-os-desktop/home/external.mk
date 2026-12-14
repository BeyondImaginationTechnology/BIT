include $(sort $(wildcard $(BR2_EXTERNAL_BEYOND_HOME_PATH)/package/*/*.mk))

# The built-in AX201 driver probes before the USB root filesystem mounts.
# Stage the pinned linux-firmware blob into the kernel tree before its build.
LINUX_DEPENDENCIES += linux-firmware
define BEYOND_HOME_STAGE_EARLY_FIRMWARE
	$(INSTALL) -D -m 0644 \
		$(LINUX_FIRMWARE_DIR)/intel/iwlwifi/iwlwifi-QuZ-a0-hr-b0-77.ucode \
		$(LINUX_DIR)/firmware/iwlwifi-QuZ-a0-hr-b0-77.ucode
endef
LINUX_PRE_BUILD_HOOKS += BEYOND_HOME_STAGE_EARLY_FIRMWARE
