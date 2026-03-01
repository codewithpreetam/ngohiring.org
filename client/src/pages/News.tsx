import { useState } from "react";
import { Link } from "wouter";
import { Input } from "@/components/ui/input";
import { Badge } from "@/components/ui/badge";
import { trpc } from "@/lib/trpc";
import Navbar from "@/components/Navbar";
import Footer from "@/components/Footer";
import { Search, Clock, User, Tag, Newspaper } from "lucide-react";

const CATEGORIES = ["All", "Sector News", "Policy", "Research", "Career Tips", "Success Stories", "Funding"];

export default function News() {
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState("All");

  const { data: allArticles, isLoading } = trpc.news.list.useQuery({
    limit: 50,
    offset: 0,
    category: category !== "All" ? category : undefined,
  });

  const articles = allArticles?.filter(a =>
    !search ||
    a.title.toLowerCase().includes(search.toLowerCase()) ||
    a.excerpt?.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <div className="min-h-screen flex flex-col bg-background">
      <Navbar />

      <div className="bg-primary/5 border-b border-border py-8">
        <div className="container">
          <h1 className="text-3xl font-bold mb-2">News & Insights</h1>
          <p className="text-muted-foreground mb-6">Stay updated with the latest from the NGO and social sector.</p>
          <div className="flex items-center gap-2 bg-white border border-border rounded-lg px-3 max-w-md">
            <Search className="w-4 h-4 text-muted-foreground shrink-0" />
            <Input
              placeholder="Search articles..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="border-0 shadow-none focus-visible:ring-0 p-0"
            />
          </div>
        </div>
      </div>

      <div className="container py-8 flex-1">
        {/* Category Filter */}
        <div className="flex flex-wrap gap-2 mb-8">
          {CATEGORIES.map((cat) => (
            <button
              key={cat}
              onClick={() => setCategory(cat)}
              className={`px-4 py-1.5 rounded-full text-sm font-medium border transition-colors ${category === cat ? "bg-primary text-primary-foreground border-primary" : "border-border hover:border-primary hover:text-primary"}`}
            >
              {cat}
            </button>
          ))}
        </div>

        {isLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {Array.from({ length: 6 }).map((_, i) => (
              <div key={i} className="bg-white rounded-xl border border-border overflow-hidden animate-pulse">
                <div className="h-40 bg-muted" />
                <div className="p-5 space-y-2">
                  <div className="h-4 bg-muted rounded w-3/4" />
                  <div className="h-3 bg-muted rounded w-full" />
                  <div className="h-3 bg-muted rounded w-2/3" />
                </div>
              </div>
            ))}
          </div>
        ) : articles && articles.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            {articles.map((article) => (
              <Link key={article.id} href={`/news/${article.slug}`}>
                <div className="bg-white rounded-xl border border-border overflow-hidden hover:shadow-md transition-shadow cursor-pointer group h-full flex flex-col">
                  {article.imageUrl ? (
                    <div className="h-44 overflow-hidden">
                      <img
                        src={article.imageUrl}
                        alt={article.title}
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                      />
                    </div>
                  ) : (
                    <div className="h-44 bg-gradient-to-br from-primary/10 to-primary/5 flex items-center justify-center">
                      <Newspaper className="w-12 h-12 text-primary/30" />
                    </div>
                  )}
                  <div className="p-5 flex flex-col flex-1">
                    <div className="flex items-center gap-2 mb-3">
                      {article.category && (
                        <Badge variant="secondary" className="text-xs">{article.category}</Badge>
                      )}
                    </div>
                    <h3 className="font-semibold text-foreground group-hover:text-primary transition-colors line-clamp-2 mb-2 flex-1">
                      {article.title}
                    </h3>
                    {article.excerpt && (
                      <p className="text-sm text-muted-foreground line-clamp-2 mb-4">{article.excerpt}</p>
                    )}
                    <div className="flex items-center gap-3 text-xs text-muted-foreground mt-auto">
                      {article.author && (
                        <span className="flex items-center gap-1">
                          <User className="w-3 h-3" />{article.author}
                        </span>
                      )}
                      {article.publishedAt && (
                        <span className="flex items-center gap-1">
                          <Clock className="w-3 h-3" />
                          {new Date(article.publishedAt).toLocaleDateString("en-IN", { day: "numeric", month: "short", year: "numeric" })}
                        </span>
                      )}
                    </div>
                  </div>
                </div>
              </Link>
            ))}
          </div>
        ) : (
          <div className="text-center py-20">
            <Newspaper className="w-16 h-16 text-muted-foreground mx-auto mb-4" />
            <h3 className="text-xl font-semibold mb-2">No articles found</h3>
            <p className="text-muted-foreground">
              {search ? "Try a different search term." : "No articles have been published yet."}
            </p>
          </div>
        )}
      </div>

      <Footer />
    </div>
  );
}
