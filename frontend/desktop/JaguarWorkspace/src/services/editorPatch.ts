import { parse, type Declaration, type Root } from 'postcss';

type Change = { start: number; end: number; text: string };

function exactChanges(source: string, code: string, fileName: string): Change[] {
  const patch = JSON.parse(code);
  if (patch?.file !== fileName || !Array.isArray(patch.edits) || !patch.edits.length) {
    throw new Error('The patch must name the active file and include at least one edit.');
  }
  const lineEnding = source.includes('\r\n') ? '\r\n' : '\n';
  const normalize = (text: string) => text.replace(/\r?\n/g, lineEnding);
  return patch.edits.map((edit: { before?: unknown; after?: unknown } | null) => {
    if (typeof edit?.before !== 'string' || !edit.before.trim() || typeof edit.after !== 'string') {
      throw new Error('Each edit needs exact existing text and its replacement.');
    }
    const before = normalize(edit.before);
    const start = source.indexOf(before);
    if (start === -1 || source.indexOf(before, start + 1) !== -1) {
      throw new Error('The patch text must match exactly once in the active file.');
    }
    return { start, end: start + before.length, text: normalize(edit.after) };
  });
}

function cssSources(source: string, language: string): { root: Root; offset: number }[] {
  if (language === 'css') return [{ root: parse(source), offset: 0 }];
  if (language !== 'html') throw new Error('Open the HTML or CSS file that contains these rules.');

  const blocks = [...source.matchAll(/<style>([\s\S]*?)<\/style\s*>/gi)];
  const document = new DOMParser().parseFromString(source, 'text/html');
  const styles = [...document.querySelectorAll('style')];
  if (!blocks.length || styles.length !== blocks.length || styles.some((style, index) =>
    style.attributes.length || style.textContent !== blocks[index][1].replace(/\r\n?/g, '\n')
  )) {
    throw new Error('The inline styles could not be matched safely. Ask Jaguar for an exact patch.');
  }
  return blocks.map((block) => ({ root: parse(block[1]), offset: block.index + '<style>'.length }));
}

function cssChanges(source: string, code: string, language: string): Change[] {
  const sheets = cssSources(source, language);
  const changes: Change[] = [];
  for (const rule of parse(code).nodes) {
    if (rule.type === 'comment') continue;
    if (rule.type !== 'rule') throw new Error('Ask Jaguar for an exact patch for this CSS snippet.');

    const matches = sheets.flatMap(({ root, offset }) => {
      const rules: { node: typeof rule; offset: number }[] = [];
      root.walkRules((node) => {
        if (node.selector === rule.selector) rules.push({ node, offset });
      });
      return rules;
    });
    if (matches.length !== 1 || matches[0].node.parent?.type !== 'root') {
      throw new Error(`The CSS rule ${rule.selector} needs one matching top-level rule.`);
    }

    const { node, offset } = matches[0];
    for (const update of rule.nodes) {
      if (update.type === 'comment') continue;
      if (update.type !== 'decl') throw new Error('Ask Jaguar for an exact patch for nested CSS.');
      const declarations = node.nodes.filter((item): item is Declaration =>
        item.type === 'decl' && (update.prop.startsWith('--')
          ? item.prop === update.prop
          : item.prop.toLowerCase() === update.prop.toLowerCase())
      );
      if (declarations.length !== 1) {
        throw new Error(`The property ${update.prop} needs one matching declaration in ${rule.selector}.`);
      }
      const current = declarations[0];
      if (current.value === update.value && !!current.important === !!update.important) continue;
      const from = current.source?.start?.offset;
      const to = current.source?.end?.offset;
      if (from === undefined || to === undefined) throw new Error('The CSS declaration location could not be verified.');
      const start = offset + from;
      const end = offset + to;
      const semicolon = source[end - 1] === ';' ? ';' : '';
      const value = update.raws.value?.raw ?? update.value;
      const lineEnding = source.includes('\r\n') ? '\r\n' : '\n';
      const text = `${current.prop}${current.raws.between}${value}${update.important ? ' !important' : ''}${semicolon}`;
      changes.push({ start, end, text: text.replace(/\r?\n/g, lineEnding) });
    }
  }
  return changes;
}

export function prepareEditorPatch(
  source: string, code: string, blockLanguage: string, fileName: string, fileLanguage: string
): string {
  let changes: Change[];
  if (blockLanguage === 'jaguar-patch') {
    try {
      changes = exactChanges(source, code, fileName);
    } catch (error) {
      if (error instanceof SyntaxError) throw new Error('The Jaguar patch contains invalid JSON.');
      throw error;
    }
  } else if (blockLanguage === 'css') {
    try {
      changes = cssChanges(source, code, fileLanguage);
    } catch (error) {
      if (error instanceof Error && error.name === 'CssSyntaxError') {
        throw new Error('The CSS could not be parsed. Ask Jaguar for an exact patch.');
      }
      throw error;
    }
  } else {
    throw new Error('Ask Jaguar for a targeted patch to edit this file. Use New File to keep this code as a separate file.');
  }

  changes.sort((a, b) => a.start - b.start);
  let cursor = 0;
  let result = '';
  let preservedText = '';
  for (const change of changes) {
    if (change.start < cursor) throw new Error('The suggested edits overlap. Ask Jaguar for a new patch.');
    const unchanged = source.slice(cursor, change.start);
    preservedText += unchanged;
    result += unchanged + change.text;
    cursor = change.end;
  }
  result += source.slice(cursor);
  if (result === source) throw new Error('This suggestion makes no changes to the active file.');
  if (!(preservedText + source.slice(cursor)).trim()) {
    throw new Error('This patch would replace the entire file. Ask Jaguar for a smaller patch.');
  }
  if (!result.trim()) throw new Error('This patch would empty the file. Ask Jaguar for a smaller patch.');
  return result;
}
