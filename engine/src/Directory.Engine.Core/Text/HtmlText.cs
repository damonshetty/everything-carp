using System.Net;
using System.Text;
using System.Text.RegularExpressions;
using HtmlAgilityPack;

namespace Directory.Engine.Core.Text;

/// <summary>
/// Turns an HTML page into readable lines (one block element per line). No scripts, styles, forms or comments.
/// By default it also drops text a visitor cannot see: the hidden attribute, aria-hidden="true", inline display:none,
/// visibility:hidden, zero font size, zero opacity and far off-screen positioning (red-team finding, 17 Nov 2026:
/// hidden text was turned into suggestions). Stylesheet classes (e.g. .hide{display:none}) are NOT evaluated.
/// </summary>
public static partial class HtmlText
{
    private static readonly HashSet<string> Skip = new(StringComparer.OrdinalIgnoreCase)
        { "script", "style", "noscript", "template", "svg", "iframe", "form", "select", "head" };

    private static readonly HashSet<string> Block = new(StringComparer.OrdinalIgnoreCase)
        { "p", "div", "li", "ul", "ol", "tr", "td", "th", "table", "h1", "h2", "h3", "h4", "h5", "h6", "br",
          "section", "article", "header", "footer", "main", "aside", "nav", "blockquote", "dt", "dd", "hr", "figcaption", "pre" };

    public static IReadOnlyList<string> ToLines(string html, bool includeHidden = false)
    {
        var doc = new HtmlDocument();
        doc.LoadHtml(html);
        var sb = new StringBuilder();
        Walk(doc.DocumentNode, sb, includeHidden);
        var lines = new List<string>();
        foreach (var raw in sb.ToString().Split('\n'))
        {
            var line = Spaces().Replace(WebUtility.HtmlDecode(raw), " ").Trim();
            if (line.Length == 0) continue;
            if (line.Length <= 400) { lines.Add(line); continue; }
            // Split very long blocks into sentences so quotes stay short and local.
            lines.AddRange(Sentence().Split(line).Select(s => s.Trim()).Where(s => s.Length > 0));
        }
        return lines;
    }

    public static string Normalise(string s) => Spaces().Replace(WebUtility.HtmlDecode(s ?? ""), " ").Trim();

    public static bool IsHidden(HtmlNode n)
    {
        if (n.NodeType != HtmlNodeType.Element) return false;
        if (n.Attributes.Contains("hidden")) return true;
        if (string.Equals(n.GetAttributeValue("aria-hidden", ""), "true", StringComparison.OrdinalIgnoreCase)) return true;
        var style = n.GetAttributeValue("style", "");
        return style.Length > 0 && HiddenStyle().IsMatch(WebUtility.HtmlDecode(style));
    }

    private static void Walk(HtmlNode node, StringBuilder sb, bool includeHidden)
    {
        if (node.NodeType == HtmlNodeType.Comment) return;
        if (node.NodeType == HtmlNodeType.Element && Skip.Contains(node.Name)) return;
        if (!includeHidden && IsHidden(node)) return;
        if (node.NodeType == HtmlNodeType.Text) { sb.Append(node.InnerText).Append(' '); return; }
        bool block = node.NodeType == HtmlNodeType.Element && Block.Contains(node.Name);
        if (block) sb.Append('\n');
        foreach (var c in node.ChildNodes) Walk(c, sb, includeHidden);
        if (block) sb.Append('\n');
    }

    [GeneratedRegex(@"\s+")] private static partial Regex Spaces();
    [GeneratedRegex(@"display\s*:\s*none|visibility\s*:\s*(hidden|collapse)|font-size\s*:\s*0(\.0+)?\s*(px|em|rem|pt|%)?\s*(;|$|!)|opacity\s*:\s*0(\.0+)?\s*(;|$|!)|(left|top|text-indent)\s*:\s*-\d{3,}", RegexOptions.IgnoreCase)]
    private static partial Regex HiddenStyle();
    [GeneratedRegex(@"(?<=[.!?])\s+(?=[A-Z£0-9])")] private static partial Regex Sentence();
}
