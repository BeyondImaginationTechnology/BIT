################################################################################
# Codex CLI (official complete musl package)
################################################################################

CODEX_CLI_VERSION = 0.177.4
CODEX_CLI_SOURCE = codex-package-x86_64-unknown-linux-musl.tar.gz
CODEX_CLI_SITE = https://github.com/openai/codex/releases/download/rust-v$(CODEX_CLI_VERSION)
CODEX_CLI_STRIP_COMPONENTS = 0
CODEX_CLI_LICENSE = Apache-2.0

define CODEX_CLI_INSTALL_TARGET_CMDS
	$(INSTALL) -d $(TARGET_DIR)/opt/codex $(TARGET_DIR)/usr/bin
	cp -a $(@D)/bin $(@D)/codex-package.json $(@D)/codex-path \
		$(@D)/codex-resources $(TARGET_DIR)/opt/codex/
	printf '%s\n' '#!/bin/sh' 'exec /opt/codex/bin/codex "$$@"' > $(TARGET_DIR)/usr/bin/codex
	chmod 0755 $(TARGET_DIR)/usr/bin/codex
endef

$(eval $(generic-package))
