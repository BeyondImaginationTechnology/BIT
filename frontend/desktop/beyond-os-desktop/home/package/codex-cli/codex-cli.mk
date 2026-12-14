################################################################################
# Codex CLI (official standalone musl binary)
################################################################################

CODEX_CLI_VERSION = 0.177.4
CODEX_CLI_SOURCE = codex-x86_64-unknown-linux-musl.tar.gz
CODEX_CLI_SITE = https://github.com/openai/codex/releases/download/rust-v$(CODEX_CLI_VERSION)
CODEX_CLI_STRIP_COMPONENTS = 0
CODEX_CLI_LICENSE = Apache-2.0

define CODEX_CLI_INSTALL_TARGET_CMDS
	$(INSTALL) -D -m 0755 $(@D)/codex-x86_64-unknown-linux-musl $(TARGET_DIR)/usr/bin/codex
endef

$(eval $(generic-package))
